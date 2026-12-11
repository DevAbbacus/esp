#!/usr/bin/env node
/*
 * DEVELOPMENT ONLY stand-in for NGINX auth_request + internal file serving.
 * Same rules as gateway/auth.php + token-lib.php: HMAC-signed, expiring,
 * asset-scoped token from the HttpOnly cookie, strict path whitelist.
 * Never use in production: use deploy/nginx.conf.example.
 *
 *   CP_PRIVATE_DIR=/path/to/esp-cp-private CP_ALLOW_ORIGIN=http://localhost:8881 \
 *   node gateway/dev-gateway.js            (listens on 127.0.0.1:8882)
 */
'use strict';
const http = require('http');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const ROOT = process.env.CP_PRIVATE_DIR;
const PORT = parseInt(process.env.CP_PORT || '8882', 10);
const PREFIX = (process.env.CP_MEDIA_PREFIX || '/cp-media').replace(/\/+$/, '');
const ORIGINS = (process.env.CP_ALLOW_ORIGIN || 'http://localhost:8881').split(',').map((s) => s.trim());
if (!ROOT) { console.error('Set CP_PRIVATE_DIR'); process.exit(1); }
const secretFile = path.join(ROOT, 'secret', 'media.key');

const TYPES = { '.m3u8': 'application/vnd.apple.mpegurl', '.ts': 'video/mp2t', '.key': 'application/octet-stream', '.vtt': 'text/vtt; charset=utf-8' };
const RE = new RegExp('^' + PREFIX.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '/([a-f0-9]{32})/(master\\.m3u8|enc\\.key|[a-z0-9]{2,12}/index\\.m3u8|[a-z0-9]{2,12}/seg_[0-9]{5}\\.ts|captions/[a-z]{2,3}(?:-[a-z0-9]{2,8})?\\.vtt)$');

const b64url = (buf) => buf.toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

function verify(token, secret) {
	if (typeof token !== 'string' || token.length > 600 || token.split('.').length !== 3) return null;
	const [v, payload, sig] = token.split('.');
	if (v !== 'v1') return null;
	const expected = b64url(crypto.createHmac('sha256', secret).update('v1.' + payload).digest());
	const a = Buffer.from(expected), b = Buffer.from(sig);
	if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;
	let claims;
	try { claims = JSON.parse(Buffer.from(payload.replace(/-/g, '+').replace(/_/g, '/'), 'base64').toString('utf8')); } catch (e) { return null; }
	if (!claims || typeof claims.a !== 'string' || !/^[a-f0-9]{32}$/.test(claims.a) || !claims.s || !claims.e) return null;
	if (parseInt(claims.e, 10) < Math.floor(Date.now() / 1000)) return null;
	return claims;
}

function cookie(req, name) {
	const raw = req.headers.cookie || '';
	for (const part of raw.split(';')) {
		const i = part.indexOf('=');
		if (i > 0 && part.slice(0, i).trim() === name) return decodeURIComponent(part.slice(i + 1).trim());
	}
	return '';
}

function send(res, code, headers) {
	res.writeHead(code, Object.assign({ 'Cache-Control': 'no-store', 'Content-Length': 0 }, headers || {}));
	res.end();
}

http.createServer((req, res) => {
	const origin = req.headers.origin;
	const cors = {};
	if (origin && ORIGINS.includes(origin)) {
		cors['Access-Control-Allow-Origin'] = origin;
		cors['Access-Control-Allow-Credentials'] = 'true';
		cors['Vary'] = 'Origin';
	}
	if (req.method === 'OPTIONS') { return send(res, 204, Object.assign({ 'Access-Control-Allow-Methods': 'GET, HEAD', 'Access-Control-Allow-Headers': 'Range' }, cors)); }
	if (req.method !== 'GET' && req.method !== 'HEAD') { return send(res, 405, cors); }

	const urlPath = req.url.split('?')[0];
	const m = urlPath.length <= 300 ? RE.exec(urlPath) : null;
	if (!m) { log(req, 403); return send(res, 403, cors); }

	let secret;
	try { secret = fs.readFileSync(secretFile, 'utf8').trim(); } catch (e) { log(req, 500); return send(res, 500, cors); }
	const claims = verify(cookie(req, 'espcp_media'), secret);
	if (!claims) { log(req, 401); return send(res, 401, cors); }
	if (claims.a !== m[1]) { log(req, 403); return send(res, 403, cors); }

	const rel = m[2] === 'enc.key' ? path.join('keys', m[1] + '.key') : path.join('hls', m[1], m[2]);
	const file = path.join(ROOT, rel);
	if (!file.startsWith(path.resolve(ROOT) + path.sep)) { return send(res, 403, cors); }
	fs.stat(file, (err, st) => {
		if (err || !st.isFile()) { log(req, 404); return send(res, 404, cors); }
		res.writeHead(200, Object.assign({
			'Content-Type': TYPES[path.extname(file)] || 'application/octet-stream',
			'Content-Length': st.size,
			'Cache-Control': 'no-store',
			'X-Content-Type-Options': 'nosniff'
		}, cors));
		if (req.method === 'HEAD') return res.end();
		fs.createReadStream(file).pipe(res);
		log(req, 200);
	});
}).listen(PORT, '127.0.0.1', () => console.log(`[dev-gateway] ${PREFIX} on http://localhost:${PORT} → ${ROOT} (DEV ONLY)`));

// Log path only — never the cookie/token.
function log(req, code) { if (process.env.CP_QUIET !== '1') console.log(code, req.method, req.url.split('?')[0]); }
