const formLogin = document.getElementById('loginForm');
const feedbackMessage = document.getElementById('feedbackMessage');
const params = new URLSearchParams(window.location.search);
const erro = params.get('erro');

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

if (formLogin) {
    formLogin.addEventListener('submit', function(event) {
        if (!formLogin.checkValidity()) {
            return;
        }

        event.preventDefault();
        document.body.classList.add('fade-out');

        setTimeout(function() {
            formLogin.submit();
        }, 500);
    });
}
