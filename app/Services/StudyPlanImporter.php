<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Level;
use App\Models\Program;
use App\Models\Specialization;
use App\Models\StudyPlan;
use Illuminate\Support\Facades\DB;

/**
 * استيراد المقررات والخطط الدراسية من ملف CSV (UTF-8).
 * الأعمدة: specialization_code, program_type, level_number, course_code, name_ar, credit_hours, is_mandatory
 * - الكل أو لا شيء: أي خطأ في أي صف يلغي الاستيراد كاملًا ويُعرض بأرقام الصفوف.
 * - إعادة الاستيراد آمنة (لا تكرار)، ولا يُعدَّل مقرر موجود؛ يُربط بالخطة فقط.
 */
class StudyPlanImporter
{
    public const HEADERS = ['specialization_code', 'program_type', 'level_number', 'course_code', 'name_ar', 'credit_hours', 'is_mandatory'];

    private const TYPES = ['bachelor' => 'bachelor', 'diploma' => 'diploma', 'بكالوريوس' => 'bachelor', 'دبلوم' => 'diploma'];

    public static function template(): string
    {
        return "\xEF\xBB\xBF".implode(',', self::HEADERS)."\n"
            ."ACC,bachelor,1,ACC101,مبادئ المحاسبة,3,1\n"
            ."ACC,diploma,1,ACC101,مبادئ المحاسبة,3,1\n";
    }

    /** @return array{created_courses:int, linked:int, errors:string[]} */
    public function import(string $path): array
    {
        $rows = $this->read($path, $errors);
        if ($errors) {
            return ['created_courses' => 0, 'linked' => 0, 'errors' => $errors];
        }

        $parsed = [];
        $seen = [];
        foreach ($rows as $line => $r) {
            $spec = Specialization::where('code', $r['specialization_code'])->first();
            $type = self::TYPES[mb_strtolower(trim($r['program_type']))] ?? null;
            $level = $r['level_number'];
            $hours = $r['credit_hours'];
            $code = trim($r['course_code']);
            $mand = trim($r['is_mandatory']);

            if (! $spec) { $errors[] = "سطر $line: التخصص «{$r['specialization_code']}» غير موجود."; continue; }
            if (! $type) { $errors[] = "سطر $line: نوع البرنامج يجب أن يكون bachelor/diploma أو بكالوريوس/دبلوم."; continue; }
            if (! $spec->allowsLevel($type)) { $errors[] = "سطر $line: التخصص «{$spec->name_ar}» لا يتيح هذا النوع (المتاح: {$spec->programTypesLabel()})."; continue; }
            if (! ctype_digit($level) || (int) $level < 1 || (int) $level > Program::YEARS[$type]) { $errors[] = "سطر $line: رقم المستوى يجب أن يكون من 1 إلى ".Program::YEARS[$type]."."; continue; }
            if ($code === '' || trim($r['name_ar']) === '') { $errors[] = "سطر $line: رمز المقرر واسمه مطلوبان."; continue; }
            if (! ctype_digit($hours) || (int) $hours < 1 || (int) $hours > 12) { $errors[] = "سطر $line: الساعات يجب أن تكون عددًا من 1 إلى 12."; continue; }
            if (! in_array($mand, ['', '0', '1'], true)) { $errors[] = "سطر $line: is_mandatory يجب أن تكون 1 أو 0 أو فارغة."; continue; }

            $existing = Course::where('code', $code)->first();
            if ($existing && $existing->specialization_id !== $spec->id) { $errors[] = "سطر $line: الرمز «{$code}» مستخدم لمقرر في تخصص آخر."; continue; }

            $key = "{$spec->id}|$type|$code";
            if (isset($seen[$key]) && $seen[$key] !== (int) $level) { $errors[] = "سطر $line: المقرر «{$code}» مكرر في مستويين من نفس البرنامج."; continue; }
            $seen[$key] = (int) $level;

            $parsed[] = [$spec, $type, (int) $level, $code, trim($r['name_ar']), (int) $hours, $mand !== '0'];
        }

        if ($errors) {
            return ['created_courses' => 0, 'linked' => 0, 'errors' => $errors];
        }

        $created = 0;
        $linked = 0;
        DB::transaction(function () use ($parsed, &$created, &$linked) {
            foreach ($parsed as [$spec, $type, $level, $code, $name, $hours, $mandatory]) {
                $program = Program::firstOrCreate(['specialization_id' => $spec->id, 'level' => $type]);
                foreach (range(1, Program::YEARS[$type]) as $n) {
                    Level::firstOrCreate(['program_id' => $program->id, 'level_number' => $n], ['name' => 'المستوى '.$n]);
                }
                $levelModel = Level::where('program_id', $program->id)->where('level_number', $level)->firstOrFail();

                $course = Course::firstOrCreate(['code' => $code], ['specialization_id' => $spec->id, 'name_ar' => $name, 'credit_hours' => $hours]);
                $created += $course->wasRecentlyCreated ? 1 : 0;

                // المقرر في مستوى آخر من نفس البرنامج: خطأ منطقي — لا ينقل بصمت
                $elsewhere = StudyPlan::where('course_id', $course->id)->where('level_id', '!=', $levelModel->id)
                    ->whereHas('level', fn ($q) => $q->where('program_id', $program->id))->exists();
                if ($elsewhere) {
                    throw new \RuntimeException("المقرر «{$code}» موجود في مستوى آخر من نفس البرنامج.");
                }

                $plan = StudyPlan::firstOrCreate(['level_id' => $levelModel->id, 'course_id' => $course->id], ['is_mandatory' => $mandatory]);
                $linked += $plan->wasRecentlyCreated ? 1 : 0;
            }
        });

        return ['created_courses' => $created, 'linked' => $linked, 'errors' => []];
    }

    private function read(string $path, ?array &$errors): array
    {
        $errors = [];
        $h = fopen($path, 'r');
        $first = fgets($h);
        if ($first === false) { $errors[] = 'الملف فارغ.'; return []; }
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $header = array_map(fn ($c) => trim($c), str_getcsv($first));
        if ($header !== self::HEADERS) {
            $errors[] = 'رأس الملف غير صحيح. الأعمدة المطلوبة بالترتيب: '.implode(', ', self::HEADERS);
            return [];
        }
        $rows = [];
        $line = 1;
        while (($raw = fgets($h)) !== false) {
            $line++;
            if (trim($raw) === '') { continue; }
            $cols = array_map('trim', str_getcsv($raw));
            if (count($cols) !== count(self::HEADERS)) { $errors[] = "سطر $line: عدد الأعمدة غير صحيح."; continue; }
            $rows[$line] = array_combine(self::HEADERS, $cols);
        }
        fclose($h);
        if (! $rows && ! $errors) { $errors[] = 'لا توجد صفوف بيانات في الملف.'; }

        return $rows;
    }
}
