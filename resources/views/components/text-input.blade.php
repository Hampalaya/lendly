@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-11 border-slate-300 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm']) }}>
