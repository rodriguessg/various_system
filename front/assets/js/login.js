// Função deve vir ANTES de ser usada
function mostrarMensagem(texto, tipo) {
    const mensagem = document.getElementById('mensagem');
    mensagem.textContent = texto;
    mensagem.className = `mensagem ${tipo}`;
    mensagem.style.display = 'block';
}

// Evento de login
document.getElementById('formLogin').addEventListener('submit', function(e) {
    e.preventDefault();

    const email = document.getElementById('email').value.trim();
    const senha = document.getElementById('senha').value;
    const mensagem = document.getElementById('mensagem');

    // Limpa mensagem anterior
    mensagem.style.display = 'none';
    mensagem.className = 'mensagem';

    if (!email || !senha) {
        mostrarMensagem('Preencha todos os campos!', 'erro');
        return;
    }

   fetch('/various_system/php/autenticar.php',  {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `email=${encodeURIComponent(email)}&senha=${encodeURIComponent(senha)}`
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erro na comunicação com o servidor.');
        }
        return response.json();
    })
    .then(data => {
        if (data.sucesso) {
            mostrarMensagem('Login realizado com sucesso! Redirecionando...', 'sucesso');
            setTimeout(() => {
                window.location.href = '/various_system/php/dashboard.php'; // ajuste conforme sua pasta
            }, 1500);
        } else {
            mostrarMensagem(data.mensagem || 'E-mail ou senha incorretos.', 'erro');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarMensagem('Erro de conexão. Tente novamente mais tarde.', 'erro');
    });
});