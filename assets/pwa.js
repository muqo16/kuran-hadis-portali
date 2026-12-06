// Kur'an Portalı — PWA kurulum ve SW kaydı
        if ("serviceWorker" in navigator) {
            window.addEventListener("load", () => navigator.serviceWorker.register("sw.js").catch(() => {}));
        }
        let pwaYuklemeOlayi = null;
        window.addEventListener("beforeinstallprompt", (e) => {
            e.preventDefault();
            pwaYuklemeOlayi = e;
            const b = document.getElementById("pwa-yukle-btn");
            if (b) b.classList.remove("hidden");
        });
        function pwaYukle() {
            if (!pwaYuklemeOlayi) return;
            pwaYuklemeOlayi.prompt();
            pwaYuklemeOlayi.userChoice.finally(() => {
                pwaYuklemeOlayi = null;
                const b = document.getElementById("pwa-yukle-btn");
                if (b) b.classList.add("hidden");
            });
        }
