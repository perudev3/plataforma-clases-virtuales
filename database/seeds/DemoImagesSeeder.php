<?php

use App\Course;
use App\User;
use Illuminate\Database\Seeder;

class DemoImagesSeeder extends Seeder
{
    /**
     * Asigna imágenes externas de marcador a los registros ficticios de ESIPEC.
     * No modifica cursos ni usuarios reales.
     */
    public function run()
    {
        $courseImages = [
            'demo-especialista-gestion-contable-tributaria' => [
                'image' => 'https://placehold.co/900x600/123B5D/FFFFFF?text=Gestion+Contable+y+Tributaria',
                'banner' => 'https://placehold.co/1600x650/123B5D/FFFFFF?text=Gestion+Contable+y+Tributaria',
            ],
            'demo-diplomado-recursos-humanos-legislacion-laboral' => [
                'image' => 'https://placehold.co/900x600/285B63/FFFFFF?text=Recursos+Humanos',
                'banner' => 'https://placehold.co/1600x650/285B63/FFFFFF?text=Recursos+Humanos+y+Legislacion+Laboral',
            ],
            'demo-excel-profesional-gestion-empresarial' => [
                'image' => 'https://placehold.co/900x600/176B55/FFFFFF?text=Excel+Profesional',
                'banner' => 'https://placehold.co/1600x650/176B55/FFFFFF?text=Excel+Profesional+Empresarial',
            ],
            'demo-diplomado-seguridad-salud-trabajo' => [
                'image' => 'https://placehold.co/900x600/744B32/FFFFFF?text=Seguridad+y+Salud',
                'banner' => 'https://placehold.co/1600x650/744B32/FFFFFF?text=Seguridad+y+Salud+en+el+Trabajo',
            ],
            'demo-costos-presupuestos-empresas' => [
                'image' => 'https://placehold.co/900x600/554A7B/FFFFFF?text=Costos+y+Presupuestos',
                'banner' => 'https://placehold.co/1600x650/554A7B/FFFFFF?text=Costos+y+Presupuestos',
            ],
            'demo-seminario-actualizacion-tributaria-2027' => [
                'image' => 'https://placehold.co/900x600/8A552F/FFFFFF?text=Actualizacion+Tributaria',
                'banner' => 'https://placehold.co/1600x650/8A552F/FFFFFF?text=Seminario+Tributario+2027',
            ],
            'demo-gestion-proyectos-herramientas-digitales' => [
                'image' => 'https://placehold.co/900x600/315B83/FFFFFF?text=Gestion+de+Proyectos',
                'banner' => 'https://placehold.co/1600x650/315B83/FFFFFF?text=Gestion+de+Proyectos+Digitales',
            ],
        ];

        foreach ($courseImages as $slug => $images) {
            Course::where('slug', $slug)->update($images);
        }

        $teacherPhotos = [
            'docente.mariana@esipec.test' => 'Mariana+Salazar',
            'docente.carlos@esipec.test' => 'Carlos+Mendoza',
            'docente.patricia@esipec.test' => 'Patricia+Vargas',
            'docente.jorge@esipec.test' => 'Jorge+Cardenas',
        ];

        foreach ($teacherPhotos as $email => $name) {
            User::where('email', $email)->update([
                'photo' => 'https://ui-avatars.com/api/?name=' . $name . '&background=123B5D&color=ffffff&size=256&bold=true',
            ]);
        }

        $students = User::where('role', 'student')
            ->where('email', 'like', 'alumno.demo%@esipec.test')
            ->orderBy('email')
            ->get();

        $backgrounds = ['285B63', '176B55', '554A7B', '315B83', '744B32', '8A552F'];

        foreach ($students as $index => $student) {
            $fullName = urlencode($student->name . ' ' . $student->lastname);

            $student->photo = 'https://ui-avatars.com/api/?name=' . $fullName
                . '&background=' . $backgrounds[$index % count($backgrounds)]
                . '&color=ffffff&size=256&bold=true';

            $student->save();
        }

        $this->command->info('Imágenes de demostración actualizadas: cursos, banners, docentes y alumnos.');
        $this->command->warn('Se utilizaron imágenes placeholder y avatares generados por URL; no se descargaron archivos al hosting.');
    }
}
