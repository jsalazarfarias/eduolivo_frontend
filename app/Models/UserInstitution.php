<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserInstitution extends Model
{
    protected $fillable = [
        'user_id',
        'institution_id',
        'role',
        'permissions'
    ];

    protected $casts = [
        'permissions' => 'array'
    ];

    // Roles del sistema
    const ROLE_SUPER_ADMIN = 'super_admin';
    const ROLE_INSTITUTION_ADMIN = 'institution_admin';
    const ROLE_TEACHER = 'teacher';
    const ROLE_STUDENT = 'student';
    const ROLE_GUARDIAN = 'guardian';

    public static function getRoles()
    {
        return [
            self::ROLE_SUPER_ADMIN => 'Super Administrador',
            self::ROLE_INSTITUTION_ADMIN => 'Administrador de Institución',
            self::ROLE_TEACHER => 'Docente',
            self::ROLE_STUDENT => 'Estudiante',
            self::ROLE_GUARDIAN => 'Acudiente',
        ];
    }
}