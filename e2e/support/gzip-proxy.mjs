// Proxy uji: meneruskan :8011 → :8010 dan mengompres respons teks (HTML, JS, CSS, JSON) dengan gzip,
// meniru server produksi (Nginx/CDN). `artisan serve` sendiri tidak mengompres, sehingga uji 4G lambat
// tanpa proxy ini akan mengukur ukuran file mentah.
import http from 'node:http';
import zlib from 'node:zlib';

const TARGET = { host: '127.0.0.1', port: 8010 };

http.createServer((req, res) => {
    const upstream = http.request({ ...TARGET, method: req.method, path: req.url, headers: { ...req.headers, 'accept-encoding': 'identity' } }, (up) => {
        const type = String(up.headers['content-type'] ?? '');
        const compressible = /text\/|javascript|json|svg|css/.test(type) && /gzip/.test(String(req.headers['accept-encoding'] ?? ''));
        const headers = { ...up.headers };

        if (compressible) {
            delete headers['content-length'];
            headers['content-encoding'] = 'gzip';
            headers.vary = 'Accept-Encoding';
            res.writeHead(up.statusCode ?? 200, headers);
            up.pipe(zlib.createGzip({ level: 6 })).pipe(res);
        } else {
            res.writeHead(up.statusCode ?? 200, headers);
            up.pipe(res);
        }
    });
    upstream.on('error', () => res.writeHead(502).end());
    req.pipe(upstream);
}).listen(8011, '127.0.0.1');
