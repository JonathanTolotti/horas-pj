<?php

test('páginas legais são públicas', function (string $url, string $title) {
    $this->get($url)->assertOk()->assertSee($title)->assertSee('Última atualização: ');
})->with([
    'privacidade' => ['/privacidade', 'Política de privacidade'],
    'termos' => ['/termos', 'Termos de uso'],
]);

test('mostram os dados do responsável quando configurados', function (string $url) {
    config([
        'legal.name' => 'Empresa Teste LTDA',
        'legal.document' => '12.345.678/0001-90',
        'legal.email' => 'contato@teste.com.br',
    ]);

    $this->get($url)
        ->assertSee('Empresa Teste LTDA')
        ->assertSee('12.345.678/0001-90')
        ->assertSee('mailto:contato@teste.com.br', false);
})->with(['/privacidade', '/termos']);

test('sem e-mail configurado, orienta a abrir um chamado', function () {
    config(['legal.email' => null]);

    $this->get('/privacidade')->assertSee('abra um chamado')->assertDontSee('mailto:', false);
});

test('landing e cadastro têm links para as páginas legais', function (string $url) {
    $this->get($url)->assertOk()
        ->assertSee(route('legal.privacy'))
        ->assertSee(route('legal.terms'));
})->with(['/', '/register']);
