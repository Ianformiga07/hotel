    <!-- FIM DO CONTEÚDO PRINCIPAL -->
</main>

<script>
// Confirmação de exclusão
function confirmarExclusao(url, msg) {
    if (confirm(msg || 'Tem certeza que deseja excluir?')) {
        window.location.href = url;
    }
}
</script>
</body>
</html>
