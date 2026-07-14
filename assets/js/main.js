window.addEventListener('scroll', () => {
    const nav = document.querySelector('nav');
    if (window.scrollY > 20) {
        nav.classList.add('shadow-md');
        nav.classList.replace('bg-transparent', 'bg-white/85');
    } else {
        nav.classList.remove('shadow-md');
        nav.classList.replace('bg-white/85', 'bg-transparent');
    }
});
