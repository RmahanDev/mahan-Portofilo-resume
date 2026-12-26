/*
 * Hidden captcha for the contact form (/captcha.php, scope "contact").
 *
 * The browser solves a small proof-of-work puzzle in the background as soon as the page loads
 * (find n so that sha256(challenge + ":" + n) starts with z zeros). Nothing is shown to the visitor:
 * the token is put into the form's hidden captcha_token field and contact-send.php accepts it once.
 * Uses WebCrypto when available and a small pure-JS SHA-256 otherwise (plain HTTP pages).
 */
(function () {
    'use strict';

    /* ---------- SHA-256 (fallback when crypto.subtle is missing) ---------- */
    var K = [
        0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
        0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
        0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
        0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
        0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
        0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
        0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
        0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2
    ];

    function utf8Bytes(text) {
        var out = [], i, c;
        for (i = 0; i < text.length; i++) {
            c = text.charCodeAt(i);
            if (c >= 0xd800 && c <= 0xdbff && i + 1 < text.length) {
                c = 0x10000 + ((c - 0xd800) << 10) + (text.charCodeAt(++i) - 0xdc00);
            }
            if (c < 0x80) {
                out.push(c);
            } else if (c < 0x800) {
                out.push(0xc0 | (c >> 6), 0x80 | (c & 63));
            } else if (c < 0x10000) {
                out.push(0xe0 | (c >> 12), 0x80 | ((c >> 6) & 63), 0x80 | (c & 63));
            } else {
                out.push(0xf0 | (c >> 18), 0x80 | ((c >> 12) & 63), 0x80 | ((c >> 6) & 63), 0x80 | (c & 63));
            }
        }
        return out;
    }

    function sha256Sync(text) {
        var bytes = utf8Bytes(text), bitLen = bytes.length * 8, i, j, w = new Array(64);
        bytes.push(0x80);
        while (bytes.length % 64 !== 56) { bytes.push(0); }
        var hi = Math.floor(bitLen / 0x100000000), lo = bitLen >>> 0;
        bytes.push((hi >>> 24) & 255, (hi >>> 16) & 255, (hi >>> 8) & 255, hi & 255);
        bytes.push((lo >>> 24) & 255, (lo >>> 16) & 255, (lo >>> 8) & 255, lo & 255);

        var H = [0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a, 0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19];
        var rotr = function (x, n) { return (x >>> n) | (x << (32 - n)); };

        for (i = 0; i < bytes.length; i += 64) {
            for (j = 0; j < 16; j++) {
                w[j] = (bytes[i + j * 4] << 24) | (bytes[i + j * 4 + 1] << 16) | (bytes[i + j * 4 + 2] << 8) | bytes[i + j * 4 + 3];
            }
            for (j = 16; j < 64; j++) {
                var s0 = rotr(w[j - 15], 7) ^ rotr(w[j - 15], 18) ^ (w[j - 15] >>> 3);
                var s1 = rotr(w[j - 2], 17) ^ rotr(w[j - 2], 19) ^ (w[j - 2] >>> 10);
                w[j] = (w[j - 16] + s0 + w[j - 7] + s1) | 0;
            }
            var a = H[0], b = H[1], c = H[2], d = H[3], e = H[4], f = H[5], g = H[6], h = H[7];
            for (j = 0; j < 64; j++) {
                var S1 = rotr(e, 6) ^ rotr(e, 11) ^ rotr(e, 25);
                var ch = (e & f) ^ (~e & g);
                var t1 = (h + S1 + ch + K[j] + w[j]) | 0;
                var S0 = rotr(a, 2) ^ rotr(a, 13) ^ rotr(a, 22);
                var maj = (a & b) ^ (a & c) ^ (b & c);
                var t2 = (S0 + maj) | 0;
                h = g; g = f; f = e; e = (d + t1) | 0; d = c; c = b; b = a; a = (t1 + t2) | 0;
            }
            H[0] = (H[0] + a) | 0; H[1] = (H[1] + b) | 0; H[2] = (H[2] + c) | 0; H[3] = (H[3] + d) | 0;
            H[4] = (H[4] + e) | 0; H[5] = (H[5] + f) | 0; H[6] = (H[6] + g) | 0; H[7] = (H[7] + h) | 0;
        }
        var out = '';
        for (i = 0; i < 8; i++) {
            out += ('00000000' + (H[i] >>> 0).toString(16)).slice(-8);
        }
        return out;
    }

    function sha256Hex(text) {
        if (window.crypto && crypto.subtle && window.TextEncoder) {
            return crypto.subtle.digest('SHA-256', new TextEncoder().encode(text)).then(function (buf) {
                var bytes = new Uint8Array(buf), out = '';
                for (var i = 0; i < bytes.length; i++) {
                    out += (bytes[i] < 16 ? '0' : '') + bytes[i].toString(16);
                }
                return out;
            });
        }
        return Promise.resolve(sha256Sync(text));
    }

    function getJson(url) {
        return fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
            if (!r.ok) { throw new Error('http ' + r.status); }
            return r.json();
        });
    }

    function sleep(ms) {
        return new Promise(function (resolve) { setTimeout(resolve, ms); });
    }

    /* Finds n so that sha256(challenge + ":" + n) starts with z zeros; resolves with the token. */
    function solve(endpoint, scope) {
        var started = Date.now();
        return getJson(endpoint + '?s=' + encodeURIComponent(scope) + '&a=challenge').then(function (ch) {
            var prefix = new Array(ch.z + 1).join('0');
            var n = 0;
            function step() {
                var base = n;
                var jobs = [];
                for (var i = 0; i < 64; i++) {
                    jobs.push(sha256Hex(ch.c + ':' + (n + i)));
                }
                n += 64;
                return Promise.all(jobs).then(function (hashes) {
                    for (var j = 0; j < hashes.length; j++) {
                        if (hashes[j].indexOf(prefix) === 0) { return base + j; }
                    }
                    return step();
                });
            }
            return step().then(function (found) {
                // The server refuses answers that come faster than a person could solve it.
                var wait = Math.max(0, (ch.wait + 0.4) * 1000 - (Date.now() - started));
                return sleep(wait).then(function () {
                    return getJson(endpoint + '?s=' + encodeURIComponent(scope) + '&a=solve&c=' + encodeURIComponent(ch.c) + '&n=' + found);
                });
            });
        }).then(function (res) { return res.t; });
    }

    /*
     * A reusable solver for one scope: token() returns a cached token, or solves a new puzzle when the cache
     * is empty; reset() forgets the token (after it was sent, since each token works once).
     */
    function solver(endpoint, scope) {
        var token = '', until = 0, pending = null;
        function tokenPromise() {
            if (token && Date.now() < until) {
                return Promise.resolve(token);
            }
            if (!pending) {
                pending = solve(endpoint, scope).then(function (t) {
                    token = t;
                    until = Date.now() + 8 * 60 * 1000;
                    pending = null;
                    return token;
                }, function (err) {
                    pending = null;
                    token = '';
                    throw err;
                });
            }
            return pending;
        }
        return {
            token: tokenPromise,
            reset: function () { token = ''; until = 0; }
        };
    }

    window.PfCaptcha = { solver: solver, sha256: sha256Hex };
})();
