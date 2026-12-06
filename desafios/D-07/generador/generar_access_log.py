import random
random.seed(7)
L = []
def linea(ip, t, ruta, cod, tam):
    h, r = divmod(t, 3600)
    m, s = divmod(r, 60)
    L.append((t, f"{ip} - - [12/Oct/2026:{h:02d}:{m:02d}:{s:02d} -0300] "GET {ruta} HTTP/1.1" {cod} {tam}"))
for k in range(96):
    linea('192.0.2.137', 5*60 + k*900, '/api/stock.php', 404, 196)
rutas = ['/admin', '/backup', '/wp-admin', '/.git/HEAD', '/config.php.bak',
         '/phpmyadmin', '/old', '/test', '/dev', '/uploads', '/db', '/sql',
         '/logs', '/tmp', '/private'] + [f'/r{i}' for i in range(72)]
for i, ruta in enumerate(rutas):
    linea('198.51.100.77', 14*3600 + 32*60 + 1 + i, ruta, 404, 196)
ips = ['203.0.113.50', '203.0.113.60', '203.0.113.61']
ips += [f'192.0.2.{n}' for n in range(100, 200) if n != 137]
for _ in range(300):
    t = random.randint(7*3600, 22*3600)
    if random.random() < 0.04:
        linea(random.choice(ips), t, '/favicon.ico', 404, 196)
    else:
        linea(random.choice(ips), t,
              random.choice(['/', '/login', '/panel', '/panel/boletas']), 200, 1234)
L.sort()
with open('desafios/D-07/material/access.log', 'w', newline='
') as f:
    f.write('
'.join(x for _, x in L) + '
')
