const formLogin = document.getElementById('loginForm');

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
