<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class FormBuilder
{
    public function select($name, $options = [], $selected = null, array $attributes = [])
    {
        $selected = $this->fieldValue($name, $selected);
        $placeholder = Arr::pull($attributes, 'placeholder');

        if (! array_key_exists('name', $attributes)) {
            $attributes['name'] = $name;
        }

        $html = '<select' . $this->attributes($attributes) . '>';

        if ($placeholder !== null) {
            $html .= '<option value=""' . ($selected === null || $selected === '' ? ' selected="selected"' : '') . '>'
                . e($placeholder, false) . '</option>';
        }

        foreach ($options as $value => $label) {
            $html .= $this->renderOption($value, $label, $selected);
        }

        return new HtmlString($html . '</select>');
    }

    public function checkbox($name, $value = 1, $checked = null, array $attributes = [])
    {
        $key = $this->inputKey($name);
        $oldInput = session()->getOldInput();
        $request = request();

        if (Arr::has($oldInput, $key)) {
            $posted = Arr::get($oldInput, $key);
        } elseif ($request->exists($key)) {
            $posted = $request->input($key);
        } elseif ($oldInput || $request->isMethod('post')) {
            $posted = false;
        } else {
            $posted = $checked;
        }

        if (is_array($posted) || $posted instanceof Collection) {
            $isChecked = $posted instanceof Collection
                ? $posted->contains('id', $value)
                : in_array($value, $posted);
        } else {
            $isChecked = (bool) $posted;
        }

        $attributes = array_merge([
            'type' => 'checkbox',
            'name' => $name,
            'value' => $value,
        ], $attributes);

        if ($isChecked) {
            $attributes['checked'] = 'checked';
        }

        return new HtmlString('<input' . $this->attributes($attributes) . '>');
    }

    private function fieldValue($name, $default)
    {
        $key = $this->inputKey($name);
        $oldInput = session()->getOldInput();

        if (Arr::has($oldInput, $key)) {
            return Arr::get($oldInput, $key);
        }

        return request()->input($key, $default);
    }

    private function inputKey($name)
    {
        return str_replace(['[]', '[', ']'], ['', '.', ''], $name);
    }

    private function renderOption($value, $label, $selected)
    {
        $attributes = ['value' => $value];

        if ($this->isSelected($value, $selected)) {
            $attributes['selected'] = 'selected';
        }

        return '<option' . $this->attributes($attributes) . '>' . e($label, false) . '</option>';
    }

    private function isSelected($value, $selected)
    {
        if (is_array($selected)) {
            return in_array($value, $selected, true) || in_array((string) $value, $selected, true);
        }

        if ($selected instanceof Collection) {
            return $selected->contains($value);
        }

        if (is_int($value) && is_bool($selected)) {
            return (bool) $value === $selected;
        }

        return (string) $value === (string) $selected;
    }

    private function attributes(array $attributes)
    {
        $html = '';

        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false) {
                continue;
            }

            if ($value === true) {
                $value = $name;
            } elseif (is_array($value)) {
                $value = json_encode($value);
            }

            $html .= ' ' . e($name, false) . '="' . e($value, false) . '"';
        }

        return $html;
    }
}
