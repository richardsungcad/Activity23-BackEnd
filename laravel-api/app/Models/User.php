<?php

namespace App\Models;

use App\Database;

class User
{
    protected $table = 'user';

    public static function find($id)
    {
        $stmt = Database::prepare("SELECT * FROM `user` WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function findByEmail($email)
    {
        $stmt = Database::prepare("SELECT * FROM `user` WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public static function create($data)
    {
        $stmt = Database::prepare("
            INSERT INTO `user` (name, email, password, verification_code, created_at, updated_at)
            VALUES (?, ?, ?, ?, NOW(), NOW())
        ");
        
        $stmt->execute([
            $data['name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_BCRYPT),
            $data['verification_code'] ?? null,
        ]);

        return Database::getInstance()->lastInsertId();
    }

    public static function update($id, $data)
    {
        $setClauses = [];
        $values = [];

        foreach ($data as $key => $value) {
            $setClauses[] = "`$key` = ?";
            $values[] = $value;
        }

        $values[] = $id;
        
        $query = "UPDATE `user` SET " . implode(', ', $setClauses) . ", updated_at = NOW() WHERE id = ?";
        $stmt = Database::prepare($query);
        $stmt->execute($values);

        return $stmt->rowCount();
    }

    public static function all()
    {
        $stmt = Database::query("SELECT * FROM `user`");
        return $stmt->fetchAll();
    }

    public static function where($column, $operator, $value)
    {
        $stmt = Database::prepare("SELECT * FROM `user` WHERE $column $operator ?");
        $stmt->execute([$value]);
        return $stmt->fetchAll();
    }

    public static function exists($email)
    {
        $stmt = Database::prepare("SELECT COUNT(*) as count FROM `user` WHERE email = ?");
        $stmt->execute([$email]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }

    public static function findByResetCode($code)
    {
        $stmt = Database::prepare("SELECT * FROM `user` WHERE reset_code = ? LIMIT 1");
        $stmt->execute([$code]);
        return $stmt->fetch();
    }
}
