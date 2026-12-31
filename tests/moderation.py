"""Exercise moderation from submission through enforcement, appeal and restoration."""

from concurrent.futures import ThreadPoolExecutor

from admin_access import access_link, form_at, status, switch_mode
from stock import Client, market


ADMIN = "?page=admin"
QUEUE = "?page=admin&tab=queue"
HISTORY = "?page=admin&tab=history"
INBOX = "?page=moderation-inbox"


def find_link(client, path, text, label):
    for record in client.get(path).select("article.record"):
        if text in record.get_text():
            return record.find("a", string=label)["href"]
    raise AssertionError(f"Missing {label} for {text}")


def task_form(client, path, task):
    return client.get(path).select_one(f'main form:has(button[name="task"][value="{task}"])')


def check_moderation():
    with market() as (url, passwords):
        owner, buyer, farmer, appointee, other = (Client(url) for _ in range(5))
        owner_email = "admin@farmconnect.test"
        buyer_email = "buyer@farmconnect.test"
        farmer_email = "farmer@farmconnect.test"
        other_email = "hari@farmconnect.test"
        for client, email in [(owner, owner_email), (buyer, buyer_email), (farmer, farmer_email),
                              (other, other_email)]:
            client.login(email, passwords[email])

        listing = buyer.get("?q=golbheda").select_one(".product-card h3 a")["href"]
        report = buyer.get(listing).select_one('a[href^="?page=report"]')["href"]
        report_form = form_at(buyer, report)
        fields = dict(reason="misleading", details="The description needs clarification.")
        assert status(buyer, QUEUE) == 404 and status(farmer, report) == 404
        assert buyer.submit(report, report_form, reason="fraud", details=fields["details"]).status_code == 422
        assert buyer.submit(report, report_form, **fields, csrf="incorrect").status_code == 422
        buyer.submit(report, report_form, **fields).raise_for_status()
        assert buyer.submit(report, report_form, **fields).status_code == 422
        case = find_link(owner, QUEUE, "Listing report", "Open case")
        assert status(buyer, case) == 404
        assert "The description needs clarification." in owner.get(case).get_text()
        assert "Details at time of report" in owner.get(case).get_text()
        assert "Listing report" in buyer.get(INBOX).get_text()
        assert "Listing report" not in other.get(INBOX).get_text()

        edit = owner.get(case).find("a", string="View listing")["href"]
        form = task_form(owner, edit, "edit-listing")
        original = buyer.get(listing)
        old_purchase = original.select_one("form.action-area")
        old_description = original.select_one(".description").get_text()
        changes = dict(task="edit-listing", name="Local Tomatoes", description="Harvested ripe. Collect in Panchkhal.",
                       local_name=form.select_one('[name="local_name"]')["value"])
        assert owner.submit(edit, form, **changes).status_code == 422
        owner.submit(edit, form, **changes, reason="Clarified the collection location.").raise_for_status()
        stale = owner.submit(edit, form, **changes, reason="Stale edit")
        assert stale.status_code == 422 and "This listing changed" in stale.text
        assert buyer.submit(listing, old_purchase, action="request", quantity="1").status_code == 422
        current = buyer.get(listing)
        assert changes["description"] in current.get_text()
        assert "80 kg available" in current.get_text()
        assert old_description in owner.get(HISTORY).get_text()
        assert "Clarified the collection location." in farmer.get(INBOX).get_text()

        buy_form = current.select_one("form.action-area")
        buyer.submit(listing, buy_form, action="request", quantity="1").raise_for_status()
        request = buyer.get("?page=requests").select_one('a[href^="?page=report"]')["href"]
        assert status(other, request) == 404
        buyer.submit(request, form_at(buyer, request), reason="pickup", details="Need help arranging pickup.").raise_for_status()
        dispute = find_link(owner, QUEUE + "&kind=request", "Purchase dispute", "Open case")
        request_detail = owner.get(dispute).find("a", string="View request")["href"]
        assert len(owner.get(request_detail).select("article.request")) == 1
        assert not other.get(request_detail).select("article.request")

        chat = current.select_one("a.chat-link")["href"]
        buyer.submit(chat, form_at(buyer, chat), action="message", body="Private produce chat.").raise_for_status()
        report_account = buyer.get(chat).select_one('a[href^="?page=report"]')["href"]
        assert status(other, report_account) == 404
        assert status(owner, chat) == 404
        buyer.submit(report_account, form_at(buyer, report_account), reason="abuse",
                     details="Please review this account's behavior.").raise_for_status()
        account_case = find_link(owner, QUEUE + "&kind=account", "Account report", "Open case")
        assert "Private produce chat." not in owner.get(account_case).get_text()

        hide_form = task_form(owner, edit, "visibility")
        owner.submit(edit, hide_form, task="visibility", reason="Checking product description.").raise_for_status()
        assert status(buyer, listing) == 404
        assert "Checking product description." in farmer.get(INBOX).get_text()
        appeal_form = form_at(farmer, INBOX)
        farmer.submit(INBOX, appeal_form, details="The description has been corrected.").raise_for_status()
        assert farmer.submit(INBOX, appeal_form, details="Duplicate appeal").status_code == 422
        forged_appeal = buyer.submit(INBOX, appeal_form, csrf=buyer.get(INBOX).select_one('[name="csrf"]')["value"],
                                    details="Someone else's listing")
        assert forged_appeal.status_code == 422
        appeal = find_link(owner, QUEUE + "&kind=appeal", "Appeal", "Open case")

        second_admin = Client(url)
        second_admin.login(owner_email, passwords[owner_email])
        forms = [form_at(client, appeal) for client in (owner, second_admin)]

        def reverse(index):
            return [owner, second_admin][index].submit(appeal, forms[index], decision="overturn",
                                                      resolution="Corrected listing approved.").status_code

        with ThreadPoolExecutor(max_workers=2) as pool:
            assert sorted(pool.map(reverse, range(2))) == [200, 422]
        assert status(buyer, listing) == 200
        assert "Corrected listing approved." in farmer.get(INBOX).get_text()
        assert len(owner.get(HISTORY + "&event=listing-restored").select("article.record")) == 1

        owner.submit(case, form_at(owner, case), decision="resolved",
                     resolution="We reviewed the listing and corrected the description.").raise_for_status()
        assert "We reviewed the listing" in buyer.get(INBOX).get_text()
        assert "We reviewed the listing" not in farmer.get(INBOX).get_text()

        account = find_link(owner, ADMIN + "&q=buyer%40farmconnect.test", buyer_email, "Manage account")
        warning = task_form(owner, account, "warn")
        owner.submit(account, warning, task="warn", reason="Please confirm pickup details in writing.").raise_for_status()
        correction = task_form(owner, account, "edit-account")
        owner.submit(account, correction, task="edit-account", reason="Corrected spelling at user's request.",
                     name="Demo Buyer Updated", district="Kaski").raise_for_status()
        assert "Demo Buyer Updated" in buyer.get("?page=profile").get_text()
        suspension = task_form(owner, account, "access")
        owner.submit(account, suspension, task="access", reason="Account under review.").raise_for_status()
        assert owner.submit(account, suspension, task="access", reason="Duplicate").status_code == 422
        assert "Log in" in buyer.get("?page=profile").select_one("main h1").get_text()
        suspended = Client(url)
        suspended.login(buyer_email, passwords[buyer_email])
        assert "Your account is suspended" in suspended.get(INBOX).get_text()
        assert "Account under review." in suspended.get(INBOX).get_text()
        suspended.submit(INBOX, form_at(suspended, INBOX), details="Please review the purchase details.").raise_for_status()
        suspension_case = find_link(owner, QUEUE + "&kind=appeal", "Demo Buyer Updated", "Open case")
        owner.submit(suspension_case, form_at(owner, suspension_case), decision="overturn",
                     resolution="Account access restored after review.").raise_for_status()
        assert "Sign in again" in suspended.get(INBOX).get_text()
        suspended.login(buyer_email, passwords[buyer_email])
        assert "Demo Buyer Updated" in suspended.get("?page=profile").get_text()

        farmer_account = find_link(owner, ADMIN, farmer_email, "Manage account")
        owner.submit(farmer_account, task_form(owner, farmer_account, "revoke"), task="revoke",
                     reason="Reviewing farm verification.").raise_for_status()
        assert status(buyer, listing) == 404
        farmer.submit(INBOX, form_at(farmer, INBOX), details="Farm details are current.").raise_for_status()
        verification_case = find_link(owner, QUEUE + "&kind=appeal", "Appeal", "Open case")
        owner.submit(verification_case, form_at(owner, verification_case),
                     decision="overturn", resolution="Confirmed original verification.").raise_for_status()
        assert status(buyer, listing) == 200

        categories = ADMIN + "&tab=categories"
        owner.submit(categories, task_form(owner, categories, "new-category"), task="new-category",
                     category="Dried herbs", reason="Separate preserved herbs.").raise_for_status()
        assert "Dried herbs" in owner.get(HISTORY).get_text()
        assert "Dried herbs" in owner.get(categories).get_text()

        settings = ADMIN + "&tab=settings"
        settings_form = task_form(owner, settings, "edit-marketplace")
        copy = dict(task="edit-marketplace", description="Shop from verified farms in Nepal.",
                    announcement="Pickup times may vary during <holiday> week.", reason="Updated seasonal copy.")
        assert status(other, settings) == 404
        owner.submit(settings, settings_form, **copy).raise_for_status()
        assert owner.submit(settings, settings_form, **copy).status_code == 422
        marketplace = buyer.get("?page=market")
        assert copy["description"] in marketplace.select_one(".hero").get_text()
        assert copy["announcement"] in marketplace.select_one("aside[aria-label]").get_text()
        assert marketplace.select_one("aside holiday") is None
        assert "Buy produce and livestock directly" in owner.get(HISTORY + "&event=marketplace-edited").get_text()

        grant = access_link(owner, farmer_email, "Grant admin access")
        owner.submit(grant, form_at(owner, grant), decision="grant", password=passwords[owner_email]).raise_for_status()
        appointee.login(farmer_email, passwords[farmer_email])
        assert status(appointee, QUEUE) == 200
        assert status(appointee, grant) == 404
        assert not task_form(appointee, edit, "visibility")
        assert not task_form(owner, farmer_account, "access")
        assert owner.submit(farmer_account, suspension, task="access", reason="Try to suspend admin").status_code == 422
        switch_mode(appointee, "buyer")
        assert status(appointee, QUEUE) == 404
        print("PASS: reports and disputes, private cases, admin corrections and history, suspension, appeals and role boundaries.")


def check_marketplace():
    with market() as (url, passwords):
        guest, owner, buyer, other, farmer = (Client(url) for _ in range(5))
        buyer_email = "buyer@farmconnect.test"
        farmer_email = "farmer@farmconnect.test"
        owner_email = "admin@farmconnect.test"
        listing = guest.get("?q=golbheda").select_one(".product-card h3 a")["href"]
        farm = guest.get(listing).select_one('a[href^="?page=farm"]')["href"]
        saved = "?page=saved"
        farm_profile = guest.get(farm)
        farm_listing = farm_profile.select_one(f'a[href="{listing}"]')
        assert farm_listing is not None
        assert "Verified farmer" in farm_profile.get_text()
        assert farmer_email not in farm_profile.get_text() and not farm_profile.select('a[href^="tel:"]')
        assert "Registration number" not in farm_profile.get_text()

        favorite = farm_listing.find_parent("article").select_one("form.favorite")
        guest.submit(farm, favorite, action="favorite").raise_for_status()
        assert guest.get(saved).select_one(".product-card h3 a")["href"] == listing
        guest.login(buyer_email, passwords[buyer_email])
        buyer.login(buyer_email, passwords[buyer_email])
        owner.login(owner_email, passwords[owner_email])
        other.login("hari@farmconnect.test", passwords["hari@farmconnect.test"])
        farmer.login(farmer_email, passwords[farmer_email])
        assert buyer.get(saved).select_one(".product-card h3 a")["href"] == listing
        assert not other.get(saved).select(".product-card")
        favorite = buyer.get(listing).select_one("form.favorite")
        assert favorite.button["aria-pressed"] == "true"
        buyer.submit(listing, favorite, action="favorite").raise_for_status()
        assert not guest.get(saved).select(".product-card")

        farm_report = buyer.get(farm).select_one('a[href*="source=farm"]')["href"]
        assert status(farmer, farm_report) == 404
        buyer.submit(farm_report, form_at(buyer, farm_report), reason="fraud",
                     details="Please verify this public farm profile.").raise_for_status()
        farm_case = find_link(owner, QUEUE + "&kind=account", "Account report", "Open case")
        assert "Please verify this public farm profile." in owner.get(farm_case).get_text()

        form = buyer.get(listing).select_one("form.action-area")
        buyer.submit(listing, form, action="request", quantity="1").raise_for_status()
        decision = farmer.get("?page=requests").select_one("article.request form.actions")
        request_id = decision.select_one('[name="id"]')["value"]
        request = "?page=requests&id=" + request_id
        review_url = "?page=leave-review&id=" + request_id
        assert status(buyer, review_url) == 404
        farmer.submit(request, decision, status="accepted").raise_for_status()
        assert status(buyer, review_url) == 404
        collected = farmer.get(request).select_one("article.request form.actions")
        farmer.submit(request, collected, status="completed").raise_for_status()
        assert status(farmer, review_url) == 404
        assert buyer.get(request).select_one('a[href^="?page=leave-review"]')["href"] == review_url

        review_form = form_at(buyer, review_url)
        assert buyer.submit(review_url, review_form, rating="0").status_code == 422
        review_body = "Pickup went well. <b>Thanks!</b>"
        buyer.submit(review_url, review_form, rating="5", body=review_body).raise_for_status()
        duplicate = buyer.submit(review_url, review_form, rating="4", body="Second review.")
        assert duplicate.status_code == 422 and "already has a review" in duplicate.text
        item = other.get(listing)
        assert review_body in item.select_one("#reviews").get_text()
        assert item.select_one("#reviews b") is None
        assert "5.0 / 5 · 1 review" in other.get(farm).get_text()
        assert not buyer.get(listing).select_one('a[href*="source=review"]')

        review_report = farmer.get(request).select_one('a[href*="source=review"]')["href"]
        assert status(buyer, review_report) == 404
        farmer.submit(review_report, form_at(farmer, review_report), reason="abuse",
                      details="Please review this comment.").raise_for_status()
        review_case = find_link(owner, QUEUE + "&kind=review", "Review report", "Open case")
        review_admin = owner.get(review_case).find("a", string="View review")["href"]
        reviews = ADMIN + "&tab=reviews&q=Local+Tomatoes"
        assert "Local Tomatoes" in owner.get(reviews + "&state=visible").get_text()
        assert status(buyer, review_admin) == 404
        visibility = task_form(owner, review_admin, "review-visibility")
        owner.submit(review_admin, visibility, task="review-visibility", reason="Checking the comment.").raise_for_status()
        assert owner.submit(review_admin, visibility, task="review-visibility", reason="Duplicate").status_code == 422
        assert review_body not in other.get(listing).get_text()
        assert "1 review" not in other.get(farm).get_text()
        assert "Local Tomatoes" in owner.get(reviews + "&state=hidden").get_text()
        buyer.submit(INBOX, form_at(buyer, INBOX), details="Please review the original comment.").raise_for_status()
        appeal = find_link(owner, QUEUE + "&kind=appeal", "Appeal", "Open case")

        grant = access_link(owner, farmer_email, "Grant admin access")
        owner.submit(grant, form_at(owner, grant), decision="grant", password=passwords[owner_email]).raise_for_status()
        seller_admin = Client(url)
        seller_admin.login(farmer_email, passwords[farmer_email])
        assert not task_form(seller_admin, review_admin, "review-visibility")
        appeal_view = seller_admin.get(appeal)
        assert not appeal_view.select_one('form:has([name="decision"])')
        csrf = appeal_view.select_one('[name="csrf"]')["value"]
        assert seller_admin.submit(appeal, form_at(owner, appeal), csrf=csrf, decision="overturn",
                                   resolution="Conflicting appeal.").status_code == 422
        assert seller_admin.submit(review_admin, task_form(owner, review_admin, "review-visibility"),
                                   csrf=csrf, task="review-visibility", reason="Conflicting moderation.").status_code == 422
        owner.submit(appeal, form_at(owner, appeal), decision="overturn",
                     resolution="Restored after checking the comment.").raise_for_status()
        assert review_body in other.get(listing).get_text()
        assert "Restored after checking the comment." in buyer.get(INBOX).get_text()
        assert "5.0 / 5 · 1 review" in other.get(farm).get_text()

        account = find_link(owner, ADMIN, farmer_email, "Manage account")
        owner.submit(account, task_form(owner, account, "revoke"), task="revoke",
                     reason="Checking farm records.").raise_for_status()
        assert status(other, farm) == 404 and status(buyer, farm_report) == 404

        print("PASS: public farm privacy, saved-listing migration, pickup reviews, moderation and reviewer conflicts.")


if __name__ == "__main__":
    check_moderation()
    check_marketplace()
