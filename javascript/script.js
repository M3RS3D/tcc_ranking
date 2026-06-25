const formLogin = document.getElementById('loginForm');
const formRegister = document.getElementById('registerForm');
const feedbackMessage = document.getElementById('feedbackMessage');
const params = new URLSearchParams(window.location.search);
const erro = params.get('erro');
const formsWithExit = [formLogin, formRegister].filter(Boolean);

const mensagensErro = {
    campos: 'Preencha o RA e a senha para continuar.',
    login: 'RA ou senha incorretos.',
    restrito: 'Faca login para acessar essa area.',
    campos_cadastro: 'Preencha os dados de cadastro corretamente.',
    senha_curta: 'A senha precisa ter pelo menos 6 caracteres.',
    senhas_diferentes: 'As senhas digitadas nao conferem.',
    email_existe: 'Este RA ou e-mail ja esta cadastrado.',
    cadastro: 'Nao foi possivel concluir o cadastro.'
};

if (feedbackMessage && erro && mensagensErro[erro]) {
    feedbackMessage.textContent = mensagensErro[erro];
    feedbackMessage.classList.add('show');
}

document.querySelectorAll('.input').forEach(function(input) {
    const field = input.closest('.field');

    function syncValueState() {
        field.classList.toggle('has-value', input.value.trim() !== '');
    }

    syncValueState();
    input.addEventListener('input', syncValueState);
});

document.querySelectorAll('[data-password-toggle]').forEach(function(button) {
    const wrapper = button.closest('.password-wrap');
    const input = wrapper ? wrapper.querySelector('input') : null;

    if (!input) {
        return;
    }

    button.addEventListener('click', function() {
        const shouldShow = input.type === 'password';

        input.type = shouldShow ? 'text' : 'password';
        button.textContent = shouldShow ? 'Ocultar' : 'Ver';
        button.setAttribute('aria-label', shouldShow ? 'Ocultar senha' : 'Mostrar senha');
        input.focus();
    });
});

document.querySelectorAll('.page-link').forEach(function(link) {
    link.addEventListener('click', function(event) {
        const href = link.getAttribute('href');

        if (!href || href.startsWith('#')) {
            return;
        }

        event.preventDefault();
        document.body.classList.add('fade-out');

        setTimeout(function() {
            window.location.href = href;
        }, 260);
    });
});

formsWithExit.forEach(function(form) {
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            return;
        }

        event.preventDefault();
        document.body.classList.add('fade-out');

        setTimeout(function() {
            form.submit();
        }, 320);
    });
});
