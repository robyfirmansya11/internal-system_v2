<div class="ta-workspace-header">
    @php
        $pageTitle = collect(filament()->getNavigation())->flatMap(fn ($group) => $group->getItems())->first(fn ($item) => $item->isActive())?->getLabel() ?? __('Workspace');
    @endphp
    @include('portal.partials.header', ['user' => filament()->auth()->user(), 'workspace' => true, 'pageTitle' => $pageTitle])
</div>
