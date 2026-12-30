<style>
    /* Sembunyikan ikon mata bawaan Edge agar tidak dobel */
    input::-ms-reveal { display: none; }
</style>
<script>
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        const input = document.getElementById(button.dataset.togglePassword);

        button.addEventListener('click', () => {
            const show = input.type === 'password';
            const label = show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi';

            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', label);
            button.title = label;
            button.querySelector('[data-icon-show]').classList.toggle('hidden', show);
            button.querySelector('[data-icon-hide]').classList.toggle('hidden', !show);
        });
    });
</script>
