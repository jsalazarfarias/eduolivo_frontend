@extends('administration.layout')

@section('title', 'Dashboard')

@section('content')
<div class="px-4 py-6 sm:px-0">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <!-- Card Usuarios -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-users text-3xl text-blue-600"></i>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Usuarios</dt>
                            <dd class="text-lg font-medium text-gray-900">{{ $usersCount }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-5 py-3">
                <div class="text-sm">
                    <a href="{{ route('administration.users.index') }}" class="font-medium text-blue-700 hover:text-blue-900">
                        Ver todos
                    </a>
                </div>
            </div>
        </div>

        <!-- Card Roles -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-user-tag text-3xl text-green-600"></i>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Roles</dt>
                            <dd class="text-lg font-medium text-gray-900">{{ $rolesCount }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-5 py-3">
                <div class="text-sm">
                    <a href="{{ route('administration.roles.index') }}" class="font-medium text-blue-700 hover:text-blue-900">
                        Ver todos
                    </a>
                </div>
            </div>
        </div>

        <!-- Card Permisos -->
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-key text-3xl text-purple-600"></i>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Permisos</dt>
                            <dd class="text-lg font-medium text-gray-900">{{ $permissionsCount }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-5 py-3">
                <div class="text-sm">
                    <a href="{{ route('administration.permissions.index') }}" class="font-medium text-blue-700 hover:text-blue-900">
                        Ver todos
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Acciones Rápidas -->
    <div class="bg-white shadow rounded-lg p-6">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Acciones Rápidas</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('administration.users.create') }}" class="bg-blue-50 hover:bg-blue-100 p-4 rounded-lg text-center">
                <i class="fas fa-user-plus text-blue-600 text-2xl mb-2"></i>
                <p class="text-sm font-medium text-gray-900">Nuevo Usuario</p>
            </a>
            <a href="{{ route('administration.roles.create') }}" class="bg-green-50 hover:bg-green-100 p-4 rounded-lg text-center">
                <i class="fas fa-plus-circle text-green-600 text-2xl mb-2"></i>
                <p class="text-sm font-medium text-gray-900">Nuevo Rol</p>
            </a>
            <a href="{{ route('administration.permissions.create') }}" class="bg-purple-50 hover:bg-purple-100 p-4 rounded-lg text-center">
                <i class="fas fa-key text-purple-600 text-2xl mb-2"></i>
                <p class="text-sm font-medium text-gray-900">Nuevo Permiso</p>
            </a>
            <a href="{{ route('administration.company_users.index') }}" class="bg-orange-50 hover:bg-orange-100 p-4 rounded-lg text-center">
                <i class="fas fa-building text-orange-600 text-2xl mb-2"></i>
                <p class="text-sm font-medium text-gray-900">Usuarios Compañía</p>
            </a>
        </div>
    </div>
</div>
@endsection