/**
 * ICT MANZA — Hero 3D Projection Particle & Geometric Network Canvas
 * Ringan, responsif terhadap waktu dan pergerakan kursor, opasitas halus.
 */
(function () {
  const canvas = document.getElementById('hero3dCanvas');
  if (!canvas) return;

  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  let width = 0;
  let height = 0;
  let dpr = Math.min(window.devicePixelRatio || 1, 2);
  let particles = [];
  const mouse = { x: 0, y: 0, targetX: 0, targetY: 0 };
  const NODE_COUNT = window.innerWidth < 768 ? 48 : 88;
  const MAX_DIST = 148;
  const FOV = 520;

  function resize() {
    width = canvas.clientWidth || window.innerWidth;
    height = canvas.clientHeight || window.innerHeight;
    canvas.width = Math.floor(width * dpr);
    canvas.height = Math.floor(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  function createParticles() {
    particles = [];
    for (let i = 0; i < NODE_COUNT; i++) {
      const radius = 210 + Math.random() * 260;
      const theta = Math.random() * Math.PI * 2;
      const phi = Math.acos(2 * Math.random() - 1);
      particles.push({
        x: radius * Math.sin(phi) * Math.cos(theta),
        y: radius * Math.sin(phi) * Math.sin(theta) * 0.72,
        z: radius * Math.cos(phi),
        size: 1.5 + Math.random() * 2.1,
        hue: Math.random() > 0.45 ? '56, 189, 248' : '99, 102, 241',
        drift: 0.4 + Math.random() * 0.8,
        phase: Math.random() * Math.PI * 2,
      });
    }
  }

  window.addEventListener('resize', resize);
  window.addEventListener('mousemove', function (e) {
    mouse.targetX = (e.clientX / window.innerWidth - 0.5) * 0.8;
    mouse.targetY = (e.clientY / window.innerHeight - 0.5) * 0.6;
  }, { passive: true });

  resize();
  createParticles();

  let angleY = 0;
  let angleX = 0.14;
  let time = 0;

  function render() {
    time += 0.008;
    mouse.x += (mouse.targetX - mouse.x) * 0.05;
    mouse.y += (mouse.targetY - mouse.y) * 0.05;

    angleY = time * 0.38 + mouse.x * 0.9;
    angleX = 0.12 + Math.sin(time * 0.3) * 0.08 + mouse.y * 0.6;

    const cosY = Math.cos(angleY);
    const sinY = Math.sin(angleY);
    const cosX = Math.cos(angleX);
    const sinX = Math.sin(angleX);

    ctx.clearRect(0, 0, width, height);

    const cx = width * 0.5;
    const cy = height * 0.48;
    const projected = [];

    for (let i = 0; i < particles.length; i++) {
      const p = particles[i];
      const wobble = Math.sin(time * p.drift + p.phase) * 14;
      const px = p.x + wobble * 0.4;
      const py = p.y + wobble * 0.6;
      const pz = p.z;

      // Rotate Y then X
      const rx = px * cosY - pz * sinY;
      const rz1 = pz * cosY + px * sinY;
      const ry = py * cosX - rz1 * sinX;
      const rz = rz1 * cosX + py * sinX;

      const scale = FOV / (FOV + rz + 320);
      if (scale <= 0) continue;

      projected.push({
        x: cx + rx * scale,
        y: cy + ry * scale,
        z: rz,
        scale,
        size: p.size * scale,
        hue: p.hue,
      });
    }

    // Draw connecting lines
    for (let i = 0; i < projected.length; i++) {
      const a = projected[i];
      for (let j = i + 1; j < projected.length; j++) {
        const b = projected[j];
        const dx = a.x - b.x;
        const dy = a.y - b.y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        if (dist < MAX_DIST) {
          const alpha = (1 - dist / MAX_DIST) * 0.34 * Math.min(a.scale, b.scale);
          ctx.beginPath();
          ctx.moveTo(a.x, a.y);
          ctx.lineTo(b.x, b.y);
          ctx.strokeStyle = `rgba(56, 189, 248, ${alpha.toFixed(3)})`;
          ctx.lineWidth = 0.85;
          ctx.stroke();
        }
      }
    }

    // Draw glowing nodes
    for (let i = 0; i < projected.length; i++) {
      const p = projected[i];
      const alpha = Math.max(0.2, Math.min(0.95, p.scale * 0.95));
      ctx.beginPath();
      ctx.arc(p.x, p.y, Math.max(1.1, p.size * 1.4), 0, Math.PI * 2);
      ctx.fillStyle = `rgba(${p.hue}, ${alpha.toFixed(3)})`;
      ctx.shadowColor = `rgba(${p.hue}, 0.65)`;
      ctx.shadowBlur = 10;
      ctx.fill();
    }
    ctx.shadowBlur = 0;

    requestAnimationFrame(render);
  }

  requestAnimationFrame(render);
})();
