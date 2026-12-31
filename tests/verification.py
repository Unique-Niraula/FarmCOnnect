"""Keep buyer history and require an independent review when a buyer starts selling."""

from stock import Client, market


def test_verification():
    with market() as (url, passwords):
        buyer = Client(url)
        buyer.login("buyer@farmconnect.test", passwords["buyer@farmconnect.test"])
        buyer.request_tomatoes()
        admin = Client(url)
        admin.login("admin@farmconnect.test", passwords["admin@farmconnect.test"])

        # The original classroom seed set verified=1 even on its sample buyer.
        application = buyer.get("?page=sell").select_one("main form.stack")
        fields = dict(action="apply-farmer", district="Kaski", locality="Pokhara, Ward 8",
                      products="Millet", method="visit", evidence="Saturday morning")
        assert buyer.submit("?page=sell", application, **dict(fields, evidence="")).status_code == 422
        result = buyer.submit("?page=sell", application, **fields)
        assert "Waiting for verification" in result.text
        assert buyer.submit("?page=sell", application, **fields).status_code == 422
        assert buyer.session.get(url + "?page=edit", timeout=8).status_code == 404

        review_link = 'a[href^="?page=review"]'
        first = admin.get("?page=admin").select_one(review_link)["href"]
        assert buyer.session.get(url + first, timeout=8).status_code == 404
        review_form = admin.get(first).select_one("main form.stack")
        assert admin.submit(first, review_form, decision="approved", review_note="").status_code == 422
        admin.submit(first, review_form, decision="changes", review_note="Suggest a date.").raise_for_status()
        correction = buyer.get("?page=sell")
        assert "Suggest a date." in correction.get_text()
        fields["evidence"] = "Saturday 2 January at 9 am"
        buyer.submit("?page=sell", correction.select_one("main form.stack"), **fields).raise_for_status()

        # An administrator may still have the previous application open in another tab.
        approval = dict(decision="approved", review_note="Checked millet field during a demo visit.")
        assert admin.submit(first, review_form, **approval).status_code == 422
        second = admin.get("?page=admin").select_one(review_link)["href"]
        assert first != second
        admin.submit(second, admin.get(second).select_one("main form.stack"), **approval).raise_for_status()
        assert approval["review_note"] in admin.get("?page=admin&tab=history&event=farmer-approved").get_text()
        assert approval["review_note"] not in buyer.get("?page=moderation-inbox").get_text()
        assert buyer.get("?page=edit").select_one('input[name="photo"]')
        switch = buyer.get("?page=listings").select_one(".account-menu form.mode-switch")
        buyer.submit("?page=listings", switch, mode="buyer").raise_for_status()
        assert "Local Tomatoes" in buyer.get("?page=requests").get_text()
        print("PASS: approval required, stale review blocked and buyer history preserved.")


if __name__ == "__main__":
    test_verification()
