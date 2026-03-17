@extends('emails.layouts.base')

@section('greeting')
    @switch($lang)
        @case('it') Ciao {{ $user->name }}, @break
        @case('ru') Привет {{ $user->name }}, @break
        @default Hello {{ $user->name }},
    @endswitch
@endsection

@section('intro')
    @switch($lang)
        @case('it') La tua task è stata creata con successo. @break
        @case('ru') Ваша задача успешно создана. @break
        @default Your task has been created successfully.
    @endswitch
@endsection

@section('task_details')
    @php
        $priorityLabels = [
            'low' => ['it' => 'Bassa', 'en' => 'Low', 'ru' => 'Низкий'],
            'medium' => ['it' => 'Media', 'en' => 'Medium', 'ru' => 'Средний'],
            'high' => ['it' => 'Alta', 'en' => 'High', 'ru' => 'Высокий'],
        ];
        $labels = [
            'title' => ['it' => 'Titolo', 'en' => 'Title', 'ru' => 'Название'],
            'description' => ['it' => 'Descrizione', 'en' => 'Description', 'ru' => 'Описание'],
            'priority' => ['it' => 'Priorità', 'en' => 'Priority', 'ru' => 'Приоритет'],
            'deadline' => ['it' => 'Scadenza', 'en' => 'Deadline', 'ru' => 'Срок'],
            'no_deadline' => ['it' => 'Nessuna', 'en' => 'None', 'ru' => 'Нет'],
        ];
    @endphp

    <p style="margin: 0 0 16px; font-size: 15px; font-weight: 600; color: #111827;">
        {{ $task->title }}
    </p>

    @if($task->description)
        <div style="margin: 0 0 16px; font-size: 14px; line-height: 22px; color: #4b5563;">
            {!! $task->description !!}
        </div>
    @endif

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
        <tr>
            <td width="50%" style="padding-right: 12px;">
                <p style="margin: 0 0 4px; font-size: 12px; color: #6b7280;">{{ $labels['priority'][$lang] ?? $labels['priority']['en'] }}</p>
                <p style="margin: 0; font-size: 14px; font-weight: 500; color: #111827;">{{ $priorityLabels[$task->priority][$lang] ?? $priorityLabels[$task->priority]['en'] }}</p>
            </td>
            <td width="50%">
                <p style="margin: 0 0 4px; font-size: 12px; color: #6b7280;">{{ $labels['deadline'][$lang] ?? $labels['deadline']['en'] }}</p>
                <p style="margin: 0; font-size: 14px; font-weight: 500; color: #111827;">
                    {{ $task->deadline ? $task->deadline->format('d/m/Y') : ($labels['no_deadline'][$lang] ?? $labels['no_deadline']['en']) }}
                </p>
            </td>
        </tr>
    </table>
@endsection

@section('button_url', $taskUrl)

@section('button_text')
    @switch($lang)
        @case('it') Visualizza Task @break
        @case('ru') Посмотреть @break
        @default View Task
    @endswitch
@endsection
