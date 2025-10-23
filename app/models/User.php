<?php
class User {
    protected $pdo;
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Register new user
    public function register($username, $email, $password) {
        $check = $this->pdo->prepare("SELECT id FROM users WHERE email = :email OR username = :username");
        $check->execute([':email' => $email, ':username' => $username]);
        if ($check->rowCount() > 0) {
            return "User already exists!";
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (username, email, password) VALUES (:u, :e, :p)");
        $stmt->execute([':u' => $username, ':e' => $email, ':p' => $hashed]);
        return true;
    }

    // Login existing user
    public function login($email, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        } else {
            return false;
        }
    }
}
?>
