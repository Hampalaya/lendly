export default function workspaceNavigation() {
    const desktop = matchMedia('(min-width: 1024px)');

    return {
        open: false,
        isDesktop: desktop.matches,
        collapsed: localStorage.getItem('sidebar-collapsed') === 'true',
        init() {
            this.onResize = () => {
                this.isDesktop = desktop.matches;
                if (this.isDesktop) this.open = false;
            };
            desktop.addEventListener('change', this.onResize);
        },
        destroy() {
            desktop.removeEventListener('change', this.onResize);
        },
        get toggleLabel() {
            if (!this.isDesktop) return 'Close sidebar';
            return this.collapsed ? 'Expand sidebar' : 'Collapse sidebar';
        },
        toggleSidebar() {
            if (!this.isDesktop) {
                this.open = false;
                return;
            }
            this.collapsed = !this.collapsed;
            localStorage.setItem('sidebar-collapsed', String(this.collapsed));
        },
    };
}
