// Seleciona o botão de entrar pelo ID
const botao = document.getElementById('Acessar');

// Escuta o clique no botão
botao.addEventListener('click', function() {
    
    // 1. Adiciona a classe "fade-out" no corpo (body) da página atual para ela começar a sumir
    document.body.classList.add('fade-out');
    
    // 2. Aguarda 500 milissegundos (o tempo da animação do CSS) antes de mudar de página
    setTimeout(function() {
        // Após a animação terminar, o navegador muda para a página 2
        window.location.href = "tela após login long-task/index2.html";
    }, 1000); // 500ms = 1.0 segundos
    
});