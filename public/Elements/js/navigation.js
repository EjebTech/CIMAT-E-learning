document.addEventListener('DOMContentLoaded', () => {
    const authBox = document.querySelector('.authentification');

    if (authBox) {
        setTimeout(() => authBox.classList.add('is-visible'), 50);
    }

    const toggleBtn = document.getElementById('toggleBtn');
    const menuSection = document.getElementById('menuSection');
    const pageContainer = document.getElementById('studentContainer')
        ?? document.getElementById('TeacherContainer')
        ?? document.getElementById('adminContainer');

    if (!toggleBtn || !menuSection || !pageContainer) {
        return;
    }

    const mobileQuery = window.matchMedia('(max-width: 768px)');
    const menuButton = document.createElement('button');
    const backdrop = document.createElement('div');

    menuButton.type = 'button';
    menuButton.className = 'mobile_menu_button';
    menuButton.setAttribute('aria-label', 'Ouvrir le menu');
    menuButton.setAttribute('aria-controls', 'menuSection');
    menuButton.setAttribute('aria-expanded', 'false');
    menuButton.innerHTML = '<i class="fa-solid fa-bars"></i>';
    backdrop.className = 'menu_backdrop';
    document.body.append(menuButton, backdrop);

    const setMobileMenu = (open) => {
        menuSection.classList.toggle('mobile_open', open);
        document.body.classList.toggle('menu_open', open);
        menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    menuButton.addEventListener('click', () => setMobileMenu(true));
    backdrop.addEventListener('click', () => setMobileMenu(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setMobileMenu(false);
        }
    });
    menuSection.addEventListener('click', (event) => {
        if (event.target.closest('a.link')) {
            setMobileMenu(false);
        }
    });
    mobileQuery.addEventListener('change', () => setMobileMenu(false));

    if (localStorage.getItem('sidebarState') === 'closed' && !mobileQuery.matches) {
        document.body.classList.add('no-transition');
        menuSection.classList.add('close', 'no-transition');
        pageContainer.classList.add('sidebar-closed');

        setTimeout(() => {
            document.body.classList.remove('no-transition');
            menuSection.classList.remove('no-transition');
        }, 50);
    }

    toggleBtn.addEventListener('click', () => {
        if (mobileQuery.matches) {
            setMobileMenu(false);

            return;
        }

        menuSection.classList.remove('no-transition');
        document.body.classList.remove('no-transition');
        menuSection.classList.toggle('close');
        pageContainer.classList.toggle('sidebar-closed');
        localStorage.setItem('sidebarState', menuSection.classList.contains('close') ? 'closed' : 'open');
    });
});
