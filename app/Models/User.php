<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nombre_completo',
        'dni',
        'fecha_nacimiento',
        'telefono',
        'email',
        'password',
        'role'
    ];

    public function cuentas()
    {
        return $this->belongsToMany(Cuenta::class, 'usuario_cuentas', 'user_id', 'cuenta_id')
            ->withPivot(['id', 'owner']) // incluir campos extra
            ->withTimestamps();
    }

    public function ingresos()
    {
        return $this->hasMany(Ingreso::class, 'user_id');
    }

    public function gastos()
    {
        return $this->hasMany(Gasto::class, 'user_id');
    }

    public function desembolsos()
    {
        return $this->hasMany(Desembolso::class, 'user_id');
    }

    public function compromisos()
    {
        return $this->hasMany(Compromiso::class, 'user_id');
    }

    public function ahorros()
    {
        return $this->hasMany(Ahorro::class, 'user_id');
    }







    public function usuarioCuentas()
    {
        return $this->hasMany(UsuarioCuenta::class, 'user_id');
    }

    public function etiquetas()
    {
        return $this->hasMany(Etiqueta::class, 'user_id');
    }

    public function creditos()
    {
        return $this->hasMany(Credito::class, 'user_id');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }
}
