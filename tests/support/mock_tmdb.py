#!/usr/bin/env python3
"""Minimal fake TMDB v3 API for local testing (fictional titles). Usage: python3 mock_tmdb.py [port]
Magic search queries: ratelimit (always 429, Retry-After 30), ratelimit1 (429 once, Retry-After 1), boom (always 500),
boom1 (500 once), garbage (200 non-JSON), slow (sleeps 12 s), empty (no results). Valid key: TESTKEY or Bearer TESTTOKEN."""
import json, re, sys, time, threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import urlparse, parse_qs

LOCK = threading.Lock(); HITS = {}; ONCE = set(); AUTHS = []
CAST = [{"name": f"Actor {i}", "character": f"Role {i}", "order": i} for i in range(1, 13)]
CAST[0:0] = [{"name": "Mara Voss", "character": "Cmdr | Hale", "order": 1}]
CAST.append({"name": "Lead Actor", "character": "Pilot", "order": 0})
MOVIES = {
 1001: {"id": 1001, "title": "Test Odyssey", "original_title": "Odyssée Test", "overview": "A crew crosses a wormhole.", "release_date": "2025-11-07", "runtime": 169,
        "vote_average": 8.43, "popularity": 123.456, "original_language": "fr",
        "spoken_languages": [{"iso_639_1": "en", "english_name": "English"}, {"iso_639_1": "fr", "english_name": "French"}],
        "production_countries": [{"name": "Canada"}], "production_companies": [{"name": "North Star Films"}, {"name": "Lumen Pictures"}],
        "genres": [{"id": 878, "name": "Science Fiction"}, {"id": 12, "name": "Adventure"}, {"id": 99999, "name": "Weird Genre"}],
        "poster_path": "/abcPoster1.jpg", "backdrop_path": "/abcBackdrop1.jpg",
        "credits": {"cast": CAST, "crew": [{"name": "Dana Kerr", "job": "Producer"}, {"name": "Ivo Brandt", "job": "Director"}]},
        "videos": {"results": [{"site": "Vimeo", "key": "VVVVVVVVVVV", "type": "Trailer"}, {"site": "YouTube", "key": "AAAAAAAAAAA", "type": "Teaser", "official": True},
                               {"site": "YouTube", "key": "BBBBBBBBBBB", "type": "Trailer", "official": True}, {"site": "YouTube", "key": "bad key!", "type": "Trailer", "official": True}]}},
 1002: {"id": 1002, "title": "Test Odyssey II", "original_title": "Test Odyssey II", "overview": "The sequel.", "release_date": "2025-12-01", "runtime": 120, "vote_average": 6.0,
        "popularity": 10, "genres": [{"id": 28, "name": "Action"}], "poster_path": "/p2.jpg"},
 1003: {"id": 1003, "title": "<script>alert(1)</script>", "original_title": "<b>x</b>", "overview": "<img src=x onerror=alert(1)>", "release_date": "2025-02-30", "runtime": 0,
        "vote_average": 99, "popularity": -5, "genres": [], "poster_path": "javascript:alert(1)", "backdrop_path": "http://evil.example/x.jpg"},
}
def eps(n, start=1, bad=False):
    return [{"episode_number": i, "name": f"Episode title {i}", "overview": f"Overview {i}", "air_date": f"2024-09-{i:02d}", "runtime": 40 + i} for i in range(start, start + n)]
TV = {
 2001: {"id": 2001, "name": "Signal Harbor", "original_name": "Signal Harbor", "overview": "A port town hears a signal.", "first_air_date": "2024-09-01", "status": "Returning Series",
        "networks": [{"name": "Net One"}], "created_by": [{"name": "Ana Fox"}], "number_of_seasons": 2, "number_of_episodes": 7, "vote_average": 8.1, "popularity": 77,
        "genres": [{"name": "Sci-Fi & Fantasy"}, {"name": "Drama"}, {"name": "Kids"}], "origin_country": ["CA"], "poster_path": "/tvp.jpg", "backdrop_path": "/tvb.jpg",
        "credits": {"cast": CAST[:3]}, "videos": {"results": []},
        "seasons": [{"season_number": 0, "name": "Specials", "episode_count": 2}, {"season_number": 1, "name": "The Beginning", "episode_count": 3}, {"season_number": 2, "name": "Season 2", "episode_count": 2}]},
 2002: {"id": 2002, "name": "Signal Fires", "overview": "Partial import test.", "first_air_date": "2023-01-01", "genres": [], "vote_average": 5,
        "seasons": [{"season_number": 1, "name": "Season 1", "episode_count": 2}, {"season_number": 2, "name": "Season 2", "episode_count": 2}, {"season_number": 3, "name": "Season 3", "episode_count": 1}]},
}
SEASONS = {
 (2001, 0): {"air_date": None, "overview": "", "episodes": [{"episode_number": 1, "name": "Behind the Scenes", "overview": "BTS", "air_date": "2024-08-01", "runtime": 12},
                                                         {"episode_number": 2, "name": "", "overview": "", "air_date": "not-a-date", "runtime": 0}]},
 (2001, 1): {"air_date": "2024-09-01", "overview": "First season.", "episodes": eps(3)},
 (2001, 2): {"air_date": "2025-09-01", "overview": "", "episodes": eps(2)},
 (2002, 1): {"air_date": "2023-01-01", "overview": "", "episodes": eps(2)},
 (2002, 3): {"air_date": "2023-03-01", "overview": "", "episodes": eps(1)},
}

class H(BaseHTTPRequestHandler):
    def log_message(self, *a): pass
    def send(self, code, body, headers=None, raw=False):
        data = body.encode() if raw else json.dumps(body).encode()
        self.send_response(code); self.send_header("Content-Type", "application/json")
        for k, v in (headers or {}).items(): self.send_header(k, v)
        self.send_header("Content-Length", str(len(data))); self.end_headers(); self.wfile.write(data)
    def do_GET(self):
        u = urlparse(self.path); q = parse_qs(u.query); path = u.path
        if path == "/_stats":
            with LOCK: return self.send(200, {"hits": HITS, "total": sum(HITS.values()), "auths": AUTHS[-20:]})
        if path == "/_reset":
            with LOCK: HITS.clear(); ONCE.clear(); AUTHS.clear()
            return self.send(200, {"ok": True})
        key = (q.get("api_key") or [""])[0]; bearer = self.headers.get("Authorization", "")
        with LOCK:
            HITS[path] = HITS.get(path, 0) + 1
            AUTHS.append("key" if key else ("bearer" if bearer else "none"))
        if not (key == "TESTKEY" or bearer == "Bearer TESTTOKEN"):
            return self.send(401, {"status_code": 7, "status_message": "Invalid API key"})
        m = re.fullmatch(r"/3/search/(movie|tv)", path)
        if m:
            term = (q.get("query") or [""])[0].lower()
            def once(name):
                with LOCK:
                    if name in ONCE: return False
                    ONCE.add(name); return True
            if term == "ratelimit": return self.send(429, {"status_message": "slow down"}, {"Retry-After": "30"})
            if term == "ratelimit1" and once("rl1"): return self.send(429, {}, {"Retry-After": "1"})
            if term == "boom": return self.send(500, {"status_message": "boom"})
            if term == "boom1" and once("b1"): return self.send(500, {})
            if term == "garbage": return self.send(200, "<html>not json</html>", raw=True)
            if term == "slow": time.sleep(12); return self.send(200, {"results": []})
            if term == "empty": return self.send(200, {"results": []})
            if m.group(1) == "movie":
                res = [{"id": i, "title": d["title"], "release_date": d.get("release_date", ""), "overview": d["overview"], "vote_average": d["vote_average"], "poster_path": d.get("poster_path")}
                       for i, d in MOVIES.items() if term and (term in d["title"].lower() or term == "any")]
            else:
                res = [{"id": i, "name": d["name"], "first_air_date": d["first_air_date"], "overview": d["overview"], "vote_average": d["vote_average"]}
                       for i, d in TV.items() if term and (term in d["name"].lower() or term == "any")]
            return self.send(200, {"page": 1, "results": res, "total_results": len(res)})
        m = re.fullmatch(r"/3/movie/(\d+)", path)
        if m: return self.send(200, MOVIES[int(m.group(1))]) if int(m.group(1)) in MOVIES else self.send(404, {"status_code": 34})
        m = re.fullmatch(r"/3/tv/(\d+)", path)
        if m: return self.send(200, TV[int(m.group(1))]) if int(m.group(1)) in TV else self.send(404, {"status_code": 34})
        m = re.fullmatch(r"/3/tv/(\d+)/season/(\d+)", path)
        if m:
            k = (int(m.group(1)), int(m.group(2)))
            if k == (2002, 2): return self.send(429, {}, {"Retry-After": "30"})
            return self.send(200, SEASONS[k]) if k in SEASONS else self.send(404, {"status_code": 34})
        self.send(404, {"status_code": 34})

if __name__ == "__main__":
    ThreadingHTTPServer(("127.0.0.1", int(sys.argv[1]) if len(sys.argv) > 1 else 8098), H).serve_forever()
