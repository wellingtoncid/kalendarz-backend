<?php
namespace Kalendarz\Domain\Entity;

class User
{
    public ?int $id;
    public ?string $email;
    public ?string $password;
    public ?string $name;
    public ?string $role;
    public ?bool $active;
    public ?string $createdAt;
    public ?string $updatedAt;

    public function __construct(
        ?string $email = null,
        ?string $password = null,
        ?string $name = null,
        ?string $role = 'volunteer'
    ) {
        $this->email = $email;
        $this->password = $password;
        $this->name = $name;
        $this->role = $role;
        $this->active = true;
    }

    public function validate(): array
    {
        $errors = [];

        if (empty($this->email)) {
            $errors[] = 'Email é obrigatório';
        } elseif (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email inválido';
        }

        if (empty($this->password)) {
            $errors[] = 'Senha é obrigatória';
        } elseif (strlen($this->password) < 6) {
            $errors[] = 'Senha deve ter pelo menos 6 caracteres';
        }

        if (empty($this->name)) {
            $errors[] = 'Nome é obrigatório';
        }

        return $errors;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'role' => $this->role,
            'active' => $this->active,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt
        ];
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role
        ];
    }
}