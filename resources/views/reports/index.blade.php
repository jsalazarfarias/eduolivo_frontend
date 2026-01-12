@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-xl shadow-lg p-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">
                    <i class="fas fa-file-alt text-blue-600 mr-3"></i>
                    Generar Reporte Académico
                </h1>
                <p class="text-gray-600 mt-2">
                    Complete los siguientes parámetros para generar el reporte académico
                </p>
            </div>

            @if(session('error'))
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-400"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700">{{ session('error') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            <form action="{{ route('reports.generate') }}" method="POST">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Company ID -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-building mr-2"></i>
                            ID de la Institución *
                        </label>
                        <input type="text" 
                               name="company_id" 
                               value="{{ old('company_id', session('report_params.company_id', '')) }}"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Ingrese el UUID de la institución"
                               required>
                        @error('company_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Nivel Educativo -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-graduation-cap mr-2"></i>
                            Orden Nivel Educativo *
                        </label>
                        <input type="number" 
                               name="educational_level_order" 
                               value="{{ old('educational_level_order', session('report_params.educational_level_order', '')) }}"
                               min="1"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Ej: 1, 2, 3..."
                               required>
                        @error('educational_level_order')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Curso -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-book mr-2"></i>
                            Orden del Curso *
                        </label>
                        <input type="number" 
                               name="course_order" 
                               value="{{ old('course_order', session('report_params.course_order', '')) }}"
                               min="1"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Ej: 1, 2, 3..."
                               required>
                        @error('course_order')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Paralelo -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-layer-group mr-2"></i>
                            Orden del Paralelo *
                        </label>
                        <input type="number" 
                               name="parallel_order" 
                               value="{{ old('parallel_order', session('report_params.parallel_order', '')) }}"
                               min="1"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Ej: 1, 2, 3..."
                               required>
                        @error('parallel_order')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Checkbox para incluir inputs -->
                <div class="mt-6">
                    <label class="inline-flex items-center">
                        <input type="checkbox" 
                               name="include_educational_inputs" 
                               value="1"
                               {{ old('include_educational_inputs', session('report_params.include_educational_inputs')) ? 'checked' : '' }}
                               class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <span class="ml-2 text-gray-700">
                            <i class="fas fa-list-check mr-2"></i>
                            Incluir inputs educativos en el reporte
                        </span>
                    </label>
                    <p class="text-sm text-gray-500 mt-1">
                        Si se marca, se incluirán los detalles de todos los inputs educativos (puede aumentar el tiempo de carga)
                    </p>
                </div>

                <!-- Botones -->
                <div class="mt-8 flex justify-end space-x-4">
                    <a href="{{ route('dashboard') }}" 
                       class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Cancelar
                    </a>
                    <button type="submit" 
                            class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
                        <i class="fas fa-play mr-2"></i>
                        Generar Reporte
                    </button>
                </div>
            </form>

            <!-- Información adicional -->
            <div class="mt-10 pt-6 border-t border-gray-200">
                <h3 class="text-lg font-medium text-gray-800 mb-3">
                    <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                    Información sobre los parámetros
                </h3>
                <div class="bg-blue-50 rounded-lg p-4">
                    <ul class="space-y-2 text-sm text-gray-700">
                        <li class="flex items-start">
                            <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                            <span><strong>ID de la Institución:</strong> UUID único de la institución educativa</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                            <span><strong>Orden Nivel Educativo:</strong> Número que representa el nivel (1=Inicial, 2=Primaria, etc.)</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                            <span><strong>Orden del Curso:</strong> Número del curso/grado (1=Primero, 2=Segundo, etc.)</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check text-green-500 mt-1 mr-2"></i>
                            <span><strong>Orden del Paralelo:</strong> Número del paralelo (1=A, 2=B, etc.)</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection