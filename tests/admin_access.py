"""Verify admin appointments, support access and revocation with separate sessions."""

from concurrent.futures import ThreadPoolExecutor
from urllib.parse import urlparse

from stock import Client, market


ADMIN_PAGE = "?page=admin"
LOGIN_PAGE = "?page=login"
PROFILE_PAGE = "?page=profile"


def form_at(client, path):
    return client.get(path).select_one("main form.stack")


def log_in(client, email, password):
    result = client.submit(LOGIN_PAGE, form_at(client, LOGIN_PAGE), action="login",
                           email=email, password=password)
    result.raise_for_status()
    return urlparse(result.url).query


def status(client, path):
    return client.session.get(client.url + path, timeout=8).status_code


def access_link(client, email, label):
    account = next(record for record in client.get(ADMIN_PAGE).select("article.record")
                   if record.select_one("small").get_text(strip=True) == email)
    return next(link["href"] for link in account.select("a") if link.get_text(strip=True) == label)


def switch_mode(client, mode):
    profile = client.get(PROFILE_PAGE)
    form = profile.select_one(f'.account-menu form:has(button[value="{mode}"])')
    assert form is not None
    client.submit(PROFILE_PAGE, form, mode=mode).raise_for_status()


def test_admin_access():
    with market() as (url, passwords):
        owner_email = "admin@farmconnect.test"
        farmer_email = "farmer@farmconnect.test"
        owner_password = passwords[owner_email]
        owner, second_owner, farmer, appointee, customer = (Client(url) for _ in range(5))
        owner.login(owner_email, owner_password)
        second_owner.login(owner_email, owner_password)
        farmer.login(farmer_email, passwords[farmer_email])
        customer.login("buyer@farmconnect.test", passwords["buyer@farmconnect.test"])

        grant = access_link(owner, farmer_email, "Grant admin access")
        assert status(farmer, grant) == 404
        grant_form = form_at(owner, grant)
        assert owner.submit(grant, grant_form, decision="grant", password="incorrect").status_code == 422

        # Two open confirmation forms still record just one grant.
        second_form = form_at(second_owner, grant)
        with ThreadPoolExecutor(max_workers=2) as pool:
            first = pool.submit(owner.submit, grant, grant_form, decision="grant", password=owner_password)
            second = pool.submit(second_owner.submit, grant, second_form, decision="grant", password=owner_password)
            assert sorted(result.result().status_code for result in (first, second)) == [200, 422]
        assert status(farmer, ADMIN_PAGE) == 404
        assert log_in(appointee, farmer_email, passwords[farmer_email]) == "page=admin"

        dashboard = appointee.get(ADMIN_PAGE)
        assert not dashboard.select('a[href^="?page=admin-access"]')
        assert status(appointee, grant) == 404

        support = "?page=support"
        customer.submit(support, form_at(customer, support), action="message",
                        body="Can you help with my purchase?").raise_for_status()
        inbox = appointee.get("?page=messages")
        thread = inbox.select_one("#inbox .chat-row")["href"]
        assert "Can you help with my purchase?" in inbox.get_text()
        reply_form = form_at(appointee, thread)
        appointee.submit(thread, reply_form, action="message",
                         body="Please send your request number.").raise_for_status()
        reply = customer.get(support).select_one(".bubble:not(.mine)")
        assert "Please send your request number." in reply.get_text()
        assert reply.select_one("small").get_text().startswith("Support")

        switch_mode(appointee, "farmer")
        assert appointee.get("?page=listings").select_one('a[href="?page=edit"]')
        assert status(appointee, thread) == 404
        switch_mode(appointee, "buyer")
        assert "My requests" in appointee.get(PROFILE_PAGE).get_text()
        switch_mode(appointee, "admin")
        directory = appointee.get(ADMIN_PAGE)
        assert directory.select_one('a[href="?page=requests"]')

        revoke = access_link(owner, farmer_email, "Revoke admin access")
        owner.submit(revoke, form_at(owner, revoke), decision="revoke",
                     password=owner_password).raise_for_status()
        assert status(appointee, ADMIN_PAGE) == 404
        assert status(appointee, thread) == 404
        appointee.get("?page=listings")

        grant = access_link(owner, farmer_email, "Grant admin access")
        owner.submit(grant, form_at(owner, grant), decision="grant",
                     password=owner_password).raise_for_status()
        assert status(appointee, ADMIN_PAGE) == 404
        fresh = Client(url)
        assert log_in(fresh, farmer_email, passwords[farmer_email]) == "page=admin"
        print("PASS: primary-admin controls, concurrent grant, support reply, mode switching, revocation and fresh login.")


if __name__ == "__main__":
    test_admin_access()
