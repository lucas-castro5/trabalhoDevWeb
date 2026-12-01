<?php

class Token {

    private PDO $conexao;

    public function __construct() {
        $this->conexao = Conexao::getConnection();
    }

    // Gera um token aleatório de 64 caracteres, válido por 2 horas, e grava na tabela tokens
    public function criar(int $usuarioId): array {
        $token = bin2hex(random_bytes(32));
        $expiraEm = date('Y-m-d H:i:s', time() + 2 * 60 * 60);

        $sql = "INSERT INTO tokens (token, expira_em, usuario_id) VALUES (:token, :expira_em, :usuario_id)";
        $smt = $this->conexao->prepare($sql);
        $smt->bindValue(':token', $token);
        $smt->bindValue(':expira_em', $expiraEm);
        $smt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $smt->execute();

        return ['token' => $token, 'expira_em' => $expiraEm];
    }

    // Retorna o registro do token se ele existir e ainda não tiver expirado; senão, false
    public function buscarValido(string $token) {
        $sql = "SELECT id_token, usuario_id, expira_em
                FROM tokens
                WHERE token = :token AND expira_em > :agora";
        $smt = $this->conexao->prepare($sql);
        $smt->bindValue(':token', $token);
        $smt->bindValue(':agora', date('Y-m-d H:i:s'));
        $smt->execute();
        return $smt->fetch(PDO::FETCH_ASSOC);
    }

    public function excluir(string $token): void {
        $smt = $this->conexao->prepare("DELETE FROM tokens WHERE token = :token");
        $smt->bindValue(':token', $token);
        $smt->execute();
    }

    // Limpeza: apaga os tokens que já expiraram
    public function excluirExpirados(): void {
        $smt = $this->conexao->prepare("DELETE FROM tokens WHERE expira_em <= :agora");
        $smt->bindValue(':agora', date('Y-m-d H:i:s'));
        $smt->execute();
    }
}