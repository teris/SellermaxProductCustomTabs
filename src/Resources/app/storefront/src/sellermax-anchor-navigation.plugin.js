const Plugin = window.PluginBaseClass;

export default class SellermaxAnchorNavigation extends Plugin {
    init() {
        this.links = Array.from(this.el.querySelectorAll('.sellermax-pcf-anchor-link'));
        this.sections = this.links
            .map((link) => document.getElementById(link.hash.slice(1)))
            .filter(Boolean);

        if (this.links.length === 0 || this.sections.length === 0) {
            return;
        }

        this.links.forEach((link) => {
            link.addEventListener('click', () => this.setActive(link.hash));
        });

        this.observer = new IntersectionObserver(
            (entries) => {
                const visible = entries.find((entry) => entry.isIntersecting);
                if (visible) {
                    this.setActive(`#${visible.target.id}`);
                }
            },
            { rootMargin: '-35% 0px -55% 0px' },
        );

        this.sections.forEach((section) => this.observer.observe(section));
        this.setActive(this.links[0].hash);
    }

    setActive(hash) {
        this.links.forEach((link) => {
            const active = link.hash === hash;
            link.classList.toggle('is-active', active);
            if (active) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    destroy() {
        if (this.observer) {
            this.observer.disconnect();
        }

        super.destroy();
    }
}
