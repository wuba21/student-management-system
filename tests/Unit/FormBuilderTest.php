<?php

namespace Tests\Unit;

use App\Support\FormFacade;
use Tests\TestCase;

class FormBuilderTest extends TestCase
{
    public function test_select_renders_placeholder_and_selected_option_safely()
    {
        $html = FormFacade::select('grade_id', [
            1 => 'Grade 9',
            2 => '<Grade 10>',
        ], 2, [
            'placeholder' => 'Choose a grade',
            'class' => 'form-control',
            'required' => 'true',
        ])->toHtml();

        $this->assertStringContainsString('<select', $html);
        $this->assertStringContainsString('class="form-control"', $html);
        $this->assertStringContainsString('<option value="">Choose a grade</option>', $html);
        $this->assertStringContainsString('<option value="2" selected="selected">&lt;Grade 10&gt;</option>', $html);
    }

    public function test_select_prefers_old_input_and_supports_array_selections()
    {
        session()->flash('_old_input', ['teacher_id' => ['2', '3']]);

        $html = FormFacade::select('teacher_id[]', [
            1 => 'Teacher 1',
            2 => 'Teacher 2',
            3 => 'Teacher 3',
        ], [1], ['multiple' => 'true'])->toHtml();

        $this->assertStringContainsString('<option value="1">Teacher 1</option>', $html);
        $this->assertStringContainsString('<option value="2" selected="selected">Teacher 2</option>', $html);
        $this->assertStringContainsString('<option value="3" selected="selected">Teacher 3</option>', $html);
    }

    public function test_checkbox_does_not_restore_checked_state_after_other_fields_were_submitted()
    {
        session()->flash('_old_input', ['other_field' => 'submitted']);

        $html = FormFacade::checkbox('enabled', 1, true)->toHtml();

        $this->assertStringContainsString('type="checkbox"', $html);
        $this->assertStringContainsString('name="enabled"', $html);
        $this->assertStringNotContainsString('checked=', $html);
    }
}
