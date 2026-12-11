import random
import logging

from twisted.internet.threads import deferToThread

logger = logging.getLogger(__name__)

class RotateUserAgentMiddleware:
    def __init__(self, user_agents):
        self.user_agents = user_agents or []

    @classmethod
    def from_crawler(cls, crawler):
        enabled = crawler.settings.getbool("UA_ROTATION_ENABLED", False)
        ua_list = crawler.settings.getlist("USER_AGENT_LIST", [])
        if not enabled:
            ua_list = []
        return cls(ua_list)

    def process_request(self, request, spider):
        if self.user_agents:
            request.headers["User-Agent"] = random.choice(self.user_agents)

class RotateProxyMiddleware:
    def __init__(self, proxies):
        self.proxies = proxies or []

    @classmethod
    def from_crawler(cls, crawler):
        enabled = crawler.settings.getbool("PROXY_ROTATION_ENABLED", False)
        proxy_list = crawler.settings.getlist("PROXY_LIST", [])
        if not enabled:
            proxy_list = []
        return cls(proxy_list)

    def process_request(self, request, spider):
        if self.proxies:
            proxy = random.choice(self.proxies)
            request.meta["proxy"] = proxy
            logger.debug("Using proxy %s for %s", proxy, request.url)


class FlareSolverrMiddleware:
    """Leitet GET-Requests ueber FlareSolverr (Cloudflare-Bypass), wenn aktiv.

    Aktiv per Spider-Argument `-a flaresolverr=1` oder Env FLARESOLVERR_ENABLED=true.
    Der Endpunkt kommt aus FLARESOLVERR_URL (z. B. http://host:8191/v1). Einzelne Requests
    koennen per meta["flaresolverr"] = False ausgenommen werden.
    Hinweis: FlareSolverr v3 kann keine eigenen Header senden (Referer etc. entfallen).
    """

    def __init__(self, url, enabled, timeout_ms):
        self.url = url
        self.enabled = enabled
        self.timeout_ms = timeout_ms

    @classmethod
    def from_crawler(cls, crawler):
        s = crawler.settings
        return cls(
            (s.get("FLARESOLVERR_URL") or "").strip(),
            s.getbool("FLARESOLVERR_ENABLED", False),
            s.getint("FLARESOLVERR_TIMEOUT_MS", 60000),
        )

    def _active(self, request, spider):
        if not self.url or request.method != "GET" or request.meta.get("flaresolverr") is False:
            return False
        arg = getattr(spider, "flaresolverr", None)
        if arg is not None:
            return str(arg).strip().lower() in {"1", "true", "yes", "on"}
        return self.enabled

    def process_request(self, request, spider):
        if not self._active(request, spider):
            return None
        return deferToThread(self._solve, request)

    def _solve(self, request):
        import json
        import re
        from html import unescape

        import requests
        from scrapy.http import HtmlResponse, TextResponse

        resp = requests.post(
            self.url,
            json={"cmd": "request.get", "url": request.url, "maxTimeout": self.timeout_ms},
            timeout=self.timeout_ms / 1000 + 15,
        )
        data = resp.json()
        solution = data.get("solution") or {}
        if data.get("status") != "ok":
            logger.warning("FlareSolverr-Fehler bei %s: %s", request.url, data.get("message"))
            return HtmlResponse(request.url, status=503, body=b"", request=request, encoding="utf-8")

        body = solution.get("response") or ""
        # Chromium verpackt reine JSON-Antworten in <pre>...</pre>.
        match = re.search(r"<body[^>]*>\s*<pre[^>]*>(.*?)</pre>", body, re.S)
        if match:
            body = unescape(match.group(1))
            try:
                json.loads(body)
            except ValueError:
                body = solution.get("response") or ""
        return TextResponse(
            solution.get("url") or request.url,
            status=int(solution.get("status") or 200),
            body=body.encode("utf-8"),
            request=request,
            encoding="utf-8",
        )
