const formulario = document.querySelector('[data-captura]');

if (formulario) {
    const nombre = formulario.elements.nombre;
    const precio = formulario.elements.precio;
    const stock = formulario.elements.stock;

    formulario.addEventListener('input', () => {
        for (const campo of [nombre, precio, stock]) {
            if (campo) campo.setCustomValidity('');
        }
    });

    formulario.addEventListener('submit', (evento) => {
        if (!nombre.value.trim()) {
            nombre.setCustomValidity('Escribe un nombre.');
        }
        if (precio && !/^[0-9]{1,8}(\.[0-9]{1,2})?$/.test(precio.value)) {
            precio.setCustomValidity('Escribe un precio válido.');
        }
        if (stock && (!stock.value || !Number.isInteger(Number(stock.value)) || Number(stock.value) < 0 || Number(stock.value) > 2147483647)) {
            stock.setCustomValidity('Escribe un stock entero válido.');
        }
        if (!formulario.reportValidity()) evento.preventDefault();
    });
}

const minimo = document.querySelector('#minimo');
if (minimo) {
    minimo.addEventListener('input', () => {
        const valor = Number(minimo.value);
        minimo.setCustomValidity(minimo.value && Number.isInteger(valor) && valor >= 0 && valor <= 2147483647
            ? '' : 'Escribe un mínimo entero válido.');
    });
}
