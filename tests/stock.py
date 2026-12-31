"""Check stock and offer decisions in an isolated copy of FarmConnect."""

from concurrent.futures import ThreadPoolExecutor
from contextlib import contextmanager
from pathlib import Path
from tempfile import TemporaryDirectory
import os
import secrets
import shutil
import socket
import subprocess
import threading
import time

from bs4 import BeautifulSoup
import requests


@contextmanager
def market():
    source = Path(__file__).resolve().parents[1]
    with TemporaryDirectory(prefix="farmconnect-") as tmp:
        root = Path(tmp)
        for folder in ("bin", "database", "app", "public", "views"):
            shutil.copytree(source / folder, root / folder)

        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = str(sock.getsockname()[1])
        url = f"http://127.0.0.1:{port}/"
        server = subprocess.Popen(
            ["./bin/start-local.sh"], cwd=root, env={**os.environ, "FARM_PORT": port},
            stdout=subprocess.DEVNULL, start_new_session=True,
        )
        try:
            for _ in range(200):
                if server.poll() is not None:
                    raise RuntimeError("Local test server stopped before startup.")
                try:
                    response = requests.get(url, timeout=1)
                    response.raise_for_status()
                    break
                except requests.ConnectionError:
                    time.sleep(0.1)
            else:
                raise TimeoutError("Local test server took over 20 seconds to start.")

            passwords = {}
            for line in (root / "var/demo-accounts.txt").read_text().splitlines():
                if "@farmconnect.test" in line:
                    email, password = line.split()[-2:]
                    passwords[email] = password
            yield url, passwords
        finally:
            if server.poll() is None:
                server.terminate()
            server.wait(timeout=15)


class Client:
    def __init__(self, url):
        self.session = requests.Session()
        self.url = url

    def get(self, path):
        response = self.session.get(self.url + path, timeout=8)
        response.raise_for_status()
        return BeautifulSoup(response.content, "html.parser")

    def submit(self, path, form, **fields):
        data = {field["name"]: field.get("value", "") for field in form.select('input[type="hidden"]')}
        data.update(fields)
        return self.session.post(self.url + path, data=data, timeout=8)

    def login(self, email, password):
        form = self.get("?page=login").select_one("form.stack")
        result = self.submit("?page=login", form, action="login", email=email, password=password)
        result.raise_for_status()

    def request_tomatoes(self):
        item_url = self.get("?q=golbheda").select_one(".product-card h3 a")["href"]
        form = self.get(item_url).select_one("form.action-area")
        result = self.submit(item_url, form, action="request", quantity="50")
        result.raise_for_status()
        assert "Request sent" in result.text


def check_counteroffer(url, passwords, buyer):
    item_url = buyer.get("?q=cauliflower").select_one(".product-card h3 a")["href"]
    purchase = buyer.get(item_url).select_one("form.action-area")
    buyer.submit(item_url, purchase, action="request", quantity="2", offer="60").raise_for_status()

    farmer = Client(url)
    farmer.login("hari@farmconnect.test", passwords["hari@farmconnect.test"])
    counter = farmer.get("?page=requests").select_one(".request .counter form")
    farmer.submit("?page=requests", counter, status="countered", counter_price="70").raise_for_status()

    pending = buyer.get("?page=requests&status=countered").select_one(".request")
    assert "Buyer offered Rs. 60" in pending.get_text()
    assert "Farmer asks Rs. 70" in pending.get_text()
    assert pending.select_one('a[href^="tel:"]') is None
    assert "46 kg left" in buyer.get("?q=cauliflower").get_text()

    # Resubmit the very same form, as can happen when a buyer retries a slow response.
    decision = pending.select_one("form.actions")
    buyer.submit("?page=requests", decision, status="accepted").raise_for_status()
    retry = buyer.submit("?page=requests", decision, status="accepted")
    assert retry.status_code == 422 and "This decision is unavailable" in retry.text
    accepted = farmer.get("?page=requests&status=accepted").select_one(".request")
    assert "Fresh Cauliflower" in accepted.get_text()
    assert accepted.select_one(".list-product strong").get_text() == "Rs. 140"
    assert accepted.select_one('a[href^="tel:"]') is not None
    assert "44 kg left" in buyer.get("?q=cauliflower").get_text()
    print("PASS: counteroffer accepted at Rs. 70 per kg. Retry blocked, 2 kg deducted once.")


def test_stock():
    with market() as (url, passwords):
        buyer = Client(url)
        buyer.login("buyer@farmconnect.test", passwords["buyer@farmconnect.test"])
        buyer.request_tomatoes()

        second = Client(url)
        signup = second.get("?page=register").select_one("form.stack")
        second.submit("?page=register", signup, action="register", name="Buyer Two", role="buyer",
                      phone="9800000010", district="Kaski", email="two@example.test",
                      password=secrets.token_hex(12)).raise_for_status()
        second.request_tomatoes()

        # Two browser sessions belonging to the same farmer, each looking at 80 kg.
        farmers = [Client(url), Client(url)]
        decisions = []
        for index, farmer in enumerate(farmers):
            farmer.login("farmer@farmconnect.test", passwords["farmer@farmconnect.test"])
            requests_page = farmer.get("?page=requests")
            decisions.append(requests_page.select(".request form.actions")[index])
        editor = farmers[0].get("?page=listings")
        edit_link = next(row.select_one("a")["href"] for row in editor.select(".record")
                         if "Local Tomatoes" in row.get_text())
        old_form = farmers[0].get(edit_link).select_one("form.stack")

        ready = threading.Barrier(2)

        def accept(index):
            ready.wait(timeout=5)
            return farmers[index].submit("?page=requests", decisions[index], status="accepted")

        with ThreadPoolExecutor(max_workers=2) as pool:
            responses = list(pool.map(accept, (0, 1)))
        assert sorted(r.status_code for r in responses) == [200, 422]
        assert any("too little stock" in r.text for r in responses)
        latest = farmers[0].get("?page=requests")
        assert len(latest.select(".status.accepted")) == 1
        assert len(latest.select(".status.pending")) == 1

        # An older edit must not put the 50 sold kilos back on the market.
        stale = farmers[0].submit(edit_link, old_form, action="listing", name="Local Tomatoes",
                                  category=old_form.select_one('[name="category"] option[selected]')["value"],
                                  district="Kavrepalanchok", description="New packing directions.",
                                  price="65", quantity="80")
        assert stale.status_code == 422 and "while you were editing" in stale.text
        result = buyer.get("?q=golbheda")
        assert "30 kg left" in result.get_text()
        print("PASS: two concurrent requests for 50 kg against 80 kg. One accepted, 30 kg left. Stale edit blocked.")
        check_counteroffer(url, passwords, buyer)


if __name__ == "__main__":
    test_stock()
