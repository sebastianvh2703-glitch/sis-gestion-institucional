<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    (() => {
        const root = document.documentElement;
        const modes = ['light', 'dark'];
        const palettes = ['petroleo', 'azul', 'esmeralda', 'terracota', 'grafito'];
        const paletteAliases = {
            indigo: 'petroleo', ocean: 'azul', blue: 'azul', azul: 'azul', azulinstitucional: 'azul',
            emerald: 'esmeralda', green: 'esmeralda', esmeralda: 'esmeralda',
            amber: 'terracota', terracotta: 'terracota', terracota: 'terracota',
            slate: 'grafito', graphite: 'grafito', grafito: 'grafito', oscuragrafito: 'grafito',
            claroinstitucional: 'petroleo', petroleo: 'petroleo',
        };
        const clean = (value) => String(value ?? '').toLowerCase().normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '').replace(/[^a-z]/g, '');
        const paletteFor = (value) => {
            const cleaned = clean(value);
            return palettes.includes(cleaned) ? cleaned : paletteAliases[cleaned];
        };

        try {
            const legacyTheme = clean(localStorage.getItem('theme'));
            const storedMode = localStorage.getItem('mode');
            const mode = modes.includes(storedMode) ? storedMode : (modes.includes(legacyTheme) ? legacyTheme : (legacyTheme.startsWith('oscuro') ? 'dark' : 'light'));
            const palette = paletteFor(localStorage.getItem('palette')) || paletteFor(legacyTheme)
                || (legacyTheme.startsWith('oscuro') ? 'grafito' : 'petroleo');
            root.dataset.mode = mode;
            root.dataset.bsTheme = mode;
            root.dataset.palette = palette;
            localStorage.setItem('mode', mode);
            localStorage.setItem('theme', mode);
            localStorage.setItem('palette', palette);
        } catch {
            root.dataset.mode = 'light';
            root.dataset.bsTheme = 'light';
            root.dataset.palette = 'petroleo';
        }
    })();
</script>
