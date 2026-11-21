<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The original seeder used a single-quoted PHP string, so the literal
        // characters "\n\n" were stored instead of a paragraph break. Fix the
        // seeded fallback template for databases that were migrated before the
        // source migration was corrected.
        $templates = DB::table('document_templates')
            ->where('name', 'Temporary Generic Template')
            ->where('is_default', true)
            ->get();

        foreach ($templates as $template) {
            $body = (string) $template->body;
            $fixed = str_replace('\\n\\n', "\n\n", $body);

            if ($fixed !== $body) {
                DB::table('document_templates')
                    ->where('id', $template->id)
                    ->update(['body' => $fixed]);
            }
        }
    }

    public function down(): void
    {
        // Leave the corrected body in place; restoring literal "\n\n" would
        // reintroduce the rendering bug.
    }
};
