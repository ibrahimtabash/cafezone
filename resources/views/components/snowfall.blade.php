{{-- ثلج متساقط بهدوء: كل ندفة تبدأ من أعلى الشاشة وتنزل بسرعة ثابتة وتمايل ناعم، ثم تعود للأعلى بموضع عشوائي جديد + سقيع على حواف الشاشة --}}
<div class="frost" aria-hidden="true"></div>
<div class="snowfall" aria-hidden="true" x-data="{
        init() {
            const rnd = (a, b) => a + Math.random() * (b - a);
            const layers = [
                { cls: 'is-far',  size: [7, 11],  speed: [18, 26], op: [0.45, 0.6] },
                { cls: 'is-mid',  size: [11, 17], speed: [26, 36], op: [0.65, 0.85] },
                { cls: 'is-near', size: [17, 25], speed: [36, 48], op: [0.85, 1] },
            ];
            const count = window.innerWidth < 640 ? 10 : 18;
            let W = window.innerWidth, H = window.innerHeight;
            window.addEventListener('resize', () => { W = window.innerWidth; H = window.innerHeight; });

            const reset = (f, spread) => {
                const l = f.layer;
                f.s = rnd(...l.size);
                f.x = rnd(0, W);
                // أول مرة: موزعة على الشاشة؛ بعدها: تبدأ من فوق حافة الشاشة مباشرة
                f.y = spread ? rnd(-H * 0.2, H) : -f.s - rnd(0, 40);
                f.v = rnd(...l.speed);            // px/ثانية — نزول ثابت وبطيء
                f.amp = rnd(6, 16);               // سعة التمايل
                f.freq = rnd(0.15, 0.3);          // تمايل بطيء
                f.phase = rnd(0, Math.PI * 2);
                f.rot = rnd(0, 360);
                f.rv = rnd(-12, 12);              // دوران خفيف
                f.el.style.width = f.el.style.height = f.s.toFixed(1) + 'px';
                f.el.style.opacity = rnd(...l.op).toFixed(2);
            };

            const flakes = [];
            for (let i = 0; i < count; i++) {
                const layer = layers[i % 3];
                const el = document.createElement('span');
                el.className = layer.cls;
                this.$el.appendChild(el);
                const f = { el, layer };
                reset(f, true);
                flakes.push(f);
            }

            let last = performance.now(), t = 0;
            const tick = (now) => {
                // حد أقصى للفارق الزمني حتى لا تقفز الندف بعد العودة للتبويب
                const dt = Math.min((now - last) / 1000, 0.05);
                last = now; t += dt;
                for (const f of flakes) {
                    f.y += f.v * dt;
                    f.rot += f.rv * dt;
                    if (f.y > H + f.s) reset(f, false);
                    const x = f.x + Math.sin(t * f.freq * Math.PI * 2 + f.phase) * f.amp;
                    f.el.style.transform = `translate3d(${x.toFixed(1)}px, ${f.y.toFixed(1)}px, 0) rotate(${f.rot.toFixed(1)}deg)`;
                }
                requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
            requestAnimationFrame(() => this.$el.classList.add('is-ready'));
        }
    }"></div>
