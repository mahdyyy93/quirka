<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 bg-gallery-accent border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gallery-accent-hover focus:bg-gallery-accent-hover active:bg-gallery-accent-hover focus:outline-none focus:ring-2 focus:ring-gallery-accent focus:ring-offset-2 focus:ring-offset-gallery-surface transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
