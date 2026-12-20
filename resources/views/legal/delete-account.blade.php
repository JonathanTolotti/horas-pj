@extends('layouts.legal')

@section('title', 'Como excluir sua conta')
@section('description', 'Como excluir sua conta do Horas PJ no site ou no aplicativo, quais dados são apagados e quais são mantidos.')
@section('plain', '1')

@section('content')
    <p>Você pode excluir sua conta do Horas PJ a qualquer momento, pelo site ou pelo aplicativo. <strong>A exclusão é imediata e não pode ser desfeita.</strong> Se quiser guardar algo, exporte seus relatórios antes.</p>

    <h2>Pelo site</h2>
    <ol>
        <li>Entre na sua conta e abra a página <a href="{{ route('profile.edit') }}">Perfil</a>.</li>
        <li>Em <strong>Excluir Conta</strong>, clique em <strong>Excluir Minha Conta</strong>.</li>
        <li>Digite sua senha e confirme.</li>
    </ol>

    <h2>Pelo aplicativo</h2>
    <ol>
        <li>Conecte o celular à internet e abra <strong>Configurações</strong>.</li>
        <li>Toque em <strong>Excluir conta</strong>.</li>
        <li>Digite sua senha e confirme.</li>
    </ol>

    <h2>O que é apagado</h2>
    <ul>
        <li>seu cadastro, as configurações e a assinatura, inclusive o período Premium que ainda restar;</li>
        <li>lançamentos de horas, cronômetro, projetos, sobreaviso, avisos e anotações;</li>
        <li>empresas, dados bancários, faturas, notas fiscais e documentos enviados;</li>
        <li>chamados de suporte e acessos de supervisores;</li>
        <li>sessões abertas e tokens de API, o que desconecta todos os aparelhos e integrações.</li>
    </ul>

    <h2>O que é mantido</h2>
    <ul>
        <li><strong>Registros de pagamento e de segurança:</strong> pelo prazo exigido por lei ou necessário para a defesa de direitos.</li>
        <li><strong>Cópias de segurança:</strong> não são alteradas no mesmo instante e são removidas depois.</li>
    </ul>
    <p>Saiba mais na <a href="{{ route('legal.privacy') }}#exclusao">Política de privacidade</a>.</p>

    <h2>Não consegue entrar?</h2>
    <p>Se esqueceu a senha, <a href="{{ route('password.request') }}">crie uma nova</a> e siga os passos acima. @include('legal.contact')</p>
@endsection
