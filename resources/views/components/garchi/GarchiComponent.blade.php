@props([
'section' => []
])

@php
    // Props a component doesn't list, such as data-garchi-section-id, go to its
    // root element through $attributes. The Visual Editor needs them.
    $sectionAttributes = new \Illuminate\View\ComponentAttributeBag(
        array_map('e', array_filter($section->props, 'is_scalar'))
    );
@endphp



@if(view()->exists('components.garchi.'.$section->name))
    @include('components.garchi.'.$section->name,
    [...$section->props, 'subSections'=> $section->children, 'attributes' => $sectionAttributes])
@endif