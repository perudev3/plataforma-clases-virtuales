<?php

use App\Certificate;
use App\Course;
use App\Review;
use App\Syllabus;
use App\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Crea información ficticia para presentar la plataforma.
     *
     * Es idempotente: no elimina datos y puede ejecutarse varias veces.
     */
    public function run()
    {
        $teachers = $this->createTeachers();
        $students = $this->createStudents();
        $courses = $this->createCourses($teachers);

        foreach ($courses as $courseIndex => $course) {
            $teacher = $teachers[$courseIndex % count($teachers)];

            $course->teachers()->syncWithoutDetaching([
                $teacher->id => ['role' => 'principal'],
            ]);

            $lessons = $this->createSyllabus($course);

            // Cada curso recibe siete matrículas ficticias, distribuidas
            // entre los doce alumnos de demostración.
            for ($offset = 0; $offset < 7; $offset++) {
                $student = $students[(($courseIndex * 2) + $offset) % count($students)];
                $progress = $this->progressFor($courseIndex, $offset);

                $course->users()->syncWithoutDetaching([
                    $student->id => [
                        'enrolled_at' => Carbon::now()->subDays(25 + ($offset * 3))->toDateTimeString(),
                        'is_paid' => true,
                    ],
                ]);

                foreach ($lessons as $lessonIndex => $lesson) {
                    if ($lessonIndex < $progress) {
                        DB::table('lesson_user')->updateOrInsert(
                            [
                                'user_id' => $student->id,
                                'course_id' => $course->id,
                                'syllabus_id' => $lesson->id,
                            ],
                            [
                                'completed_at' => Carbon::now()->subDays(max(1, 8 - $lessonIndex))->toDateTimeString(),
                                'created_at' => Carbon::now()->subDays(8)->toDateTimeString(),
                                'updated_at' => Carbon::now()->toDateTimeString(),
                            ]
                        );
                    }
                }

                if ($progress === count($lessons)) {
                    Certificate::firstOrCreate(
                        [
                            'user_id' => $student->id,
                            'course_id' => $course->id,
                        ],
                        [
                            'code' => sprintf('ESIPEC-DEMO-%04d-%02d', $course->id, $student->id),
                            'issued_at' => Carbon::now()->subDays(2),
                        ]
                    );
                }

                if ($offset < 4) {
                    Review::firstOrCreate(
                        [
                            'course_id' => $course->id,
                            'user_id' => $student->id,
                        ],
                        [
                            'student_name' => $student->name . ' ' . $student->lastname,
                            'rating' => 4 + (($courseIndex + $offset) % 2),
                            'comment' => $this->reviewComment($courseIndex, $offset),
                        ]
                    );
                }
            }
        }

        $this->command->info('Datos de demostración ESIPEC creados o verificados correctamente.');
        $this->command->info('Docentes: ' . count($teachers) . ' | Alumnos: ' . count($students) . ' | Cursos: ' . count($courses));
        $this->command->warn('Cuentas ficticias: contraseña inicial Demo12345! (solo para demostración).');
    }

    private function createTeachers()
    {
        $records = [
            ['name' => 'Mariana', 'lastname' => 'Salazar Paredes', 'dni' => '71000001', 'email' => 'docente.mariana@esipec.test', 'whatsapp' => '999700101', 'academic_level' => 'Contadora Pública Colegiada - Especialista en tributación'],
            ['name' => 'Carlos', 'lastname' => 'Mendoza Ruiz', 'dni' => '71000002', 'email' => 'docente.carlos@esipec.test', 'whatsapp' => '999700102', 'academic_level' => 'Magíster en Gestión Empresarial'],
            ['name' => 'Patricia', 'lastname' => 'Vargas León', 'dni' => '71000003', 'email' => 'docente.patricia@esipec.test', 'whatsapp' => '999700103', 'academic_level' => 'Abogada - Especialista en derecho laboral'],
            ['name' => 'Jorge', 'lastname' => 'Cárdenas Flores', 'dni' => '71000004', 'email' => 'docente.jorge@esipec.test', 'whatsapp' => '999700104', 'academic_level' => 'Ingeniero Industrial - Especialista en seguridad y salud'],
        ];

        return collect($records)->map(function ($record) {
            return User::firstOrCreate(
                ['email' => $record['email']],
                array_merge($record, [
                    'role' => 'teacher',
                    'password' => Hash::make('Demo12345!'),
                    'email_verified_at' => Carbon::now(),
                    'photo' => null,
                ])
            );
        })->all();
    }

    private function createStudents()
    {
        $names = [
            ['Andrea', 'Cruz Ramírez'],
            ['Luis', 'Torres Mendoza'],
            ['Camila', 'Reyes Castillo'],
            ['Diego', 'Herrera Flores'],
            ['Valeria', 'Rojas Medina'],
            ['Mateo', 'García Paredes'],
            ['Luciana', 'Vega Salazar'],
            ['Sebastián', 'Castro León'],
            ['Daniela', 'Campos Ruiz'],
            ['Gabriel', 'Navarro Silva'],
            ['Fernanda', 'Aguilar Ríos'],
            ['Nicolás', 'Paredes Soto'],
        ];

        $students = [];

        foreach ($names as $index => $name) {
            $number = str_pad($index + 1, 2, '0', STR_PAD_LEFT);
            $students[] = User::firstOrCreate(
                ['email' => 'alumno.demo' . $number . '@esipec.test'],
                [
                    'name' => $name[0],
                    'lastname' => $name[1],
                    'dni' => (string) (72000000 + $index + 1),
                    'whatsapp' => '988700' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                    'role' => 'student',
                    'academic_level' => $index % 2 === 0 ? 'Estudios superiores' : 'Profesional',
                    'password' => Hash::make('Demo12345!'),
                    'email_verified_at' => Carbon::now(),
                    'photo' => null,
                ]
            );
        }

        return $students;
    }

    private function createCourses(array $teachers)
    {
        $records = [
            [
                'title' => 'Especialista en Gestión Contable y Tributaria',
                'slug' => 'demo-especialista-gestion-contable-tributaria',
                'subtitle' => 'Domina los procesos contables y las obligaciones tributarias.',
                'programa' => 'especializacion',
                'price' => 420.00,
                'discount_price' => 350.00,
                'duration_weeks' => 12,
                'hours' => 120,
                'class_days' => 'Martes y jueves',
                'description' => 'Programa integral orientado a fortalecer las competencias para gestionar procesos contables, analizar obligaciones tributarias y aplicar criterios técnicos en organizaciones.',
                'directed_to' => 'Contadores, asistentes contables, administradores y estudiantes de ciencias empresariales.',
            ],
            [
                'title' => 'Diplomado en Recursos Humanos y Legislación Laboral',
                'slug' => 'demo-diplomado-recursos-humanos-legislacion-laboral',
                'subtitle' => 'Gestiona personas con criterio estratégico y normativo.',
                'programa' => 'diplomado',
                'price' => 520.00,
                'discount_price' => 450.00,
                'duration_weeks' => 16,
                'hours' => 160,
                'class_days' => 'Lunes y miércoles',
                'description' => 'Formación aplicada en administración de personal, contratación, planillas, beneficios sociales y cumplimiento de la normativa laboral vigente.',
                'directed_to' => 'Profesionales de recursos humanos, administradores, abogados y emprendedores.',
            ],
            [
                'title' => 'Excel Profesional para la Gestión Empresarial',
                'slug' => 'demo-excel-profesional-gestion-empresarial',
                'subtitle' => 'Convierte datos en reportes y decisiones.',
                'programa' => 'curso',
                'price' => 180.00,
                'discount_price' => 150.00,
                'duration_weeks' => 6,
                'hours' => 48,
                'class_days' => 'Sábados',
                'description' => 'Aprende a organizar información, utilizar funciones, construir tablas dinámicas y desarrollar reportes para las áreas administrativas y financieras.',
                'directed_to' => 'Estudiantes, asistentes administrativos y profesionales de todas las áreas.',
            ],
            [
                'title' => 'Diplomado en Seguridad y Salud en el Trabajo',
                'slug' => 'demo-diplomado-seguridad-salud-trabajo',
                'subtitle' => 'Prevención, gestión de riesgos y cultura de seguridad.',
                'programa' => 'diplomado',
                'price' => 490.00,
                'discount_price' => 420.00,
                'duration_weeks' => 14,
                'hours' => 140,
                'class_days' => 'Martes y viernes',
                'description' => 'Desarrolla capacidades para identificar peligros, evaluar riesgos, implementar controles y fortalecer los sistemas de gestión de seguridad y salud en el trabajo.',
                'directed_to' => 'Supervisores, prevencionistas, profesionales y responsables de seguridad.',
            ],
            [
                'title' => 'Costos y Presupuestos para Empresas',
                'slug' => 'demo-costos-presupuestos-empresas',
                'subtitle' => 'Controla costos y mejora la rentabilidad.',
                'programa' => 'curso',
                'price' => 210.00,
                'discount_price' => 175.00,
                'duration_weeks' => 7,
                'hours' => 56,
                'class_days' => 'Lunes y jueves',
                'description' => 'Identifica costos directos e indirectos, estructura presupuestos y utiliza indicadores para mejorar el control financiero de una empresa.',
                'directed_to' => 'Emprendedores, administradores, contadores y analistas financieros.',
            ],
            [
                'title' => 'Seminario de Actualización Tributaria 2027',
                'slug' => 'demo-seminario-actualizacion-tributaria-2027',
                'subtitle' => 'Actualiza tus conocimientos para el nuevo ejercicio.',
                'programa' => 'seminario',
                'price' => 90.00,
                'discount_price' => 75.00,
                'duration_weeks' => 1,
                'hours' => 8,
                'class_days' => 'Sábado',
                'description' => 'Seminario práctico sobre criterios tributarios, obligaciones formales y recomendaciones para una adecuada gestión fiscal.',
                'directed_to' => 'Contadores, asistentes contables, empresarios y estudiantes.',
            ],
            [
                'title' => 'Gestión de Proyectos con Herramientas Digitales',
                'slug' => 'demo-gestion-proyectos-herramientas-digitales',
                'subtitle' => 'Planifica, organiza y mide resultados.',
                'programa' => 'curso',
                'price' => 240.00,
                'discount_price' => 199.00,
                'duration_weeks' => 8,
                'hours' => 64,
                'class_days' => 'Miércoles y sábados',
                'description' => 'Conoce herramientas y metodologías para planificar actividades, administrar recursos, gestionar riesgos y realizar seguimiento de proyectos.',
                'directed_to' => 'Coordinadores, emprendedores, profesionales y estudiantes.',
            ],
        ];

        $courses = [];

        foreach ($records as $index => $record) {
            $teacher = $teachers[$index % count($teachers)];
            $course = Course::firstOrCreate(
                ['slug' => $record['slug']],
                array_merge($record, [
                    'description' => $record['description'],
                    'is_paid' => true,
                    'currency' => 'PEN',
                    'start_date' => Carbon::now()->addDays(10 + ($index * 4))->toDateString(),
                    'modality' => 'Virtual',
                    'has_certificate' => true,
                    'certificate_type' => 'Certificado digital',
                    'has_qr' => true,
                    'image' => null,
                    'banner' => null,
                    'promo_video' => null,
                    'status' => true,
                    'user_id' => $teacher->id,
                    'price_display' => 'discount',
                    'is_featured' => $index < 3,
                    'start_time' => '19:00:00',
                    'end_time' => '21:00:00',
                ])
            );

            $courses[] = $course;
        }

        return $courses;
    }

    private function createSyllabus(Course $course)
    {
        $modules = [
            ['title' => 'Fundamentos y conceptos clave', 'description' => 'Principios, conceptos esenciales y marco general del programa.'],
            ['title' => 'Herramientas y procedimientos', 'description' => 'Métodos de trabajo, herramientas y procedimientos de aplicación.'],
            ['title' => 'Casos prácticos aplicados', 'description' => 'Resolución guiada de situaciones reales del entorno profesional.'],
            ['title' => 'Evaluación y proyecto final', 'description' => 'Integración de aprendizajes y evaluación de competencias.'],
        ];

        $lessons = [];

        foreach ($modules as $index => $module) {
            $lesson = Syllabus::firstOrCreate(
                [
                    'course_id' => $course->id,
                    'title' => 'Módulo ' . ($index + 1) . ': ' . $module['title'],
                ],
                [
                    'description' => $module['description'],
                    'duration' => 90,
                    'type' => 'video',
                    'video_url' => null,
                    'zoom_link' => null,
                    'pdf' => null,
                    'is_preview' => $index === 0,
                    'order' => $index + 1,
                ]
            );

            $lessons[] = $lesson;
        }

        return $lessons;
    }

    private function progressFor($courseIndex, $offset)
    {
        // Dos matrículas por curso llegan al 100 % para mostrar certificados.
        if ($offset === 0 || ($offset === 1 && $courseIndex % 2 === 0)) {
            return 4;
        }

        return 1 + (($courseIndex + $offset) % 3);
    }

    private function reviewComment($courseIndex, $offset)
    {
        $comments = [
            'Contenido claro y muy bien organizado. Los ejemplos ayudan a llevar lo aprendido al trabajo.',
            'Excelente experiencia de aprendizaje. Las clases son prácticas y fáciles de seguir.',
            'Los materiales están bien estructurados y permiten repasar cada tema a nuestro ritmo.',
            'Muy buen acompañamiento docente y contenidos útiles para el desarrollo profesional.',
        ];

        return $comments[($courseIndex + $offset) % count($comments)];
    }
}
