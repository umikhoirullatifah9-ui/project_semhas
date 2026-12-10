const navToggle = document.getElementById('landingNavToggle');
const navLinks = document.getElementById('landingLinks');
if (navToggle && navLinks) {
    navToggle.addEventListener('click', function () {
        navLinks.classList.toggle('open');
    });
    navLinks.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            navLinks.classList.remove('open');
        });
    });
}

function gambarGarisPortal() {
    const canvas = document.getElementById('porgCanvas');
    const svg = document.getElementById('portalOrgLines');
    if (!canvas || !svg) return;

    const cRect = canvas.getBoundingClientRect();
    if (cRect.width === 0 || cRect.height === 0) return;

    const w = Math.max(1, Math.round(cRect.width));
    const h = Math.max(1, Math.round(cRect.height));
    svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
    svg.setAttribute('width', w);
    svg.setAttribute('height', h);
    while (svg.firstChild) {
        svg.removeChild(svg.firstChild);
    }

    function rectOf(el) {
        const r = el.getBoundingClientRect();
        return {
            left: r.left - cRect.left,
            right: r.right - cRect.left,
            top: r.top - cRect.top,
            bottom: r.bottom - cRect.top,
            cx: (r.left + r.right) / 2 - cRect.left,
            cy: (r.top + r.bottom) / 2 - cRect.top
        };
    }
    function box(id) {
        const el = document.getElementById(id);
        return el ? rectOf(el) : null;
    }
    function line(x1, y1, x2, y2, dashed) {
        const l = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        l.setAttribute('x1', x1.toFixed(1));
        l.setAttribute('y1', y1.toFixed(1));
        l.setAttribute('x2', x2.toFixed(1));
        l.setAttribute('y2', y2.toFixed(1));
        l.setAttribute('stroke', dashed ? '#64748b' : '#1e3a8a');
        l.setAttribute('stroke-width', dashed ? '1.4' : '1.8');
        if (dashed) {
            l.setAttribute('stroke-dasharray', '4,3');
        }
        svg.appendChild(l);
    }

    const pembina = box('pbox-pembina');
    const demis   = box('pbox-demisioner');
    const ketua   = box('pbox-ketua');
    const wakil   = box('pbox-wakil');
    const sek     = box('pbox-sekretaris');
    const ben     = box('pbox-bendahara');
    const stSek   = box('pbox-staff-sek');
    const stBen   = box('pbox-staff-ben');
    const depts   = ['pbox-dept-sarpras', 'pbox-dept-pembinaan', 'pbox-kapuslitbang', 'pbox-dept-kompetisi', 'pbox-dept-kominfo']
        .map(box).filter(Boolean);
    const kapus   = box('pbox-kapuslitbang');
    const kadivs  = Array.from(canvas.querySelectorAll('.porg-kadiv-box')).map(rectOf);
    const anggota = box('pbox-anggota-aktif');

    if (!pembina || !ketua || !wakil || !kapus || !anggota) return;

    const axisX = kapus.cx;

    // 1. Sumbu vertikal komando utama (solid)
    line(axisX, pembina.bottom, axisX, ketua.top, false);
    line(axisX, ketua.bottom, axisX, wakil.top, false);
    line(axisX, wakil.bottom, axisX, kapus.top, false);
    line(axisX, kapus.bottom, axisX, anggota.top, false);

    // 2. Garis koordinasi ke Demisioner (putus-putus)
    if (demis) {
        line(axisX, demis.cy, demis.left, demis.cy, true);
    }

    // 3. Cabang siku dari Wakil Ketua Umum ke Sekretaris & Bendahara Umum (solid)
    if (sek && ben) {
        line(wakil.left, wakil.cy, sek.cx, wakil.cy, false);
        line(sek.cx, wakil.cy, sek.cx, sek.top, false);
        line(wakil.right, wakil.cy, ben.cx, wakil.cy, false);
        line(ben.cx, wakil.cy, ben.cx, ben.top, false);
        line(sek.right, sek.cy, ben.left, ben.cy, true);
    }

    // 4. Garis komando ke Staff & koordinasi antar Staff
    if (sek && stSek) line(sek.cx, sek.bottom, stSek.cx, stSek.top, false);
    if (ben && stBen) line(ben.cx, ben.bottom, stBen.cx, stBen.top, false);
    if (stSek && stBen) line(stSek.right, stSek.cy, stBen.left, stBen.cy, true);

    // 5. Garis koordinasi antar 5 kotak Departemen & Kapuslitbang (putus-putus)
    for (let i = 0; i < depts.length - 1; i++) {
        const leftBox = depts[i];
        const rightBox = depts[i + 1];
        const midY = (leftBox.cy + rightBox.cy) / 2;
        line(leftBox.right, midY, rightBox.left, midY, true);
    }

    // 6. Garis distributor atas & kolektor bawah untuk baris Kadiv (solid)
    if (kadivs.length > 0) {
        const minTop = Math.min(...kadivs.map(k => k.top));
        const maxBottom = Math.max(...kadivs.map(k => k.bottom));
        const distY = (kapus.bottom + minTop) / 2;
        const collY = (maxBottom + anggota.top) / 2;
        const firstX = kadivs[0].cx;
        const lastX = kadivs[kadivs.length - 1].cx;

        line(firstX, distY, lastX, distY, false);
        line(firstX, collY, lastX, collY, false);

        kadivs.forEach(function (k) {
            line(k.cx, distY, k.cx, k.top, false);
            line(k.cx, k.bottom, k.cx, collY, false);
        });
    }
}

let porgFitMode = true;
function perbaruiSkalaPortal() {
    const viewport  = document.getElementById('porgViewport');
    const spacer    = document.getElementById('porgFitSpacer');
    const scaleWrap = document.getElementById('porgScaleWrap');
    const canvas    = document.getElementById('porgCanvas');
    if (!viewport || !spacer || !scaleWrap || !canvas) return;

    scaleWrap.style.transform = 'none';
    spacer.style.width = '';
    spacer.style.height = '';

    gambarGarisPortal();

    const availW = Math.max(240, viewport.clientWidth);
    const canvasW = canvas.offsetWidth;
    const canvasH = canvas.offsetHeight;

    if (porgFitMode && canvasW > 0 && availW < canvasW) {
        const scale = availW / canvasW;
        scaleWrap.style.transform = 'scale(' + scale.toFixed(4) + ')';
        spacer.style.width  = Math.ceil(canvasW * scale) + 'px';
        spacer.style.height = Math.ceil(canvasH * scale) + 'px';
    } else {
        spacer.style.width  = canvasW + 'px';
        spacer.style.height = canvasH + 'px';
    }
}

const btnPorgView = document.getElementById('btnPorgToggleView');
const btnPorgZoom = document.getElementById('btnPorgToggleZoom');
if (btnPorgView) {
    btnPorgView.addEventListener('click', function () {
        document.body.classList.toggle('porg-show-mobile');
        const isMob = document.body.classList.contains('porg-show-mobile');
        btnPorgView.textContent = isMob ? 'Tampilkan Bagan' : 'Tampilan Daftar Mobile';
        btnPorgView.classList.toggle('active', !isMob);
        if (!isMob) perbaruiSkalaPortal();
    });
}
if (btnPorgZoom) {
    btnPorgZoom.addEventListener('click', function () {
        porgFitMode = !porgFitMode;
        btnPorgZoom.textContent = porgFitMode ? 'Zoom: Pas Layar' : 'Zoom: 100% (Geser)';
        perbaruiSkalaPortal();
    });
}

document.addEventListener('DOMContentLoaded', perbaruiSkalaPortal);
window.addEventListener('load', perbaruiSkalaPortal);
window.addEventListener('resize', perbaruiSkalaPortal);
