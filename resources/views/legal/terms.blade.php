@extends('layouts.legal')

@section('title', 'Termos de uso')
@section('description', 'As regras para usar o Horas PJ: conta, planos, pagamento, cancelamento e responsabilidades.')

@section('content')
    <p>Estes termos valem para o uso do Horas PJ no site, no aplicativo e na API. Ao criar uma conta, você declara que leu e concorda com eles e com a <a href="{{ route('legal.privacy') }}">Política de privacidade</a>.</p>

    <h2>1. O serviço</h2>
    <p>O Horas PJ ajuda profissionais a registrar horas, calcular valores, emitir relatórios e organizar faturas e notas fiscais. O serviço é oferecido por {{ config('legal.name') ?: 'Horas PJ' }}@if(config('legal.document')), CPF/CNPJ {{ config('legal.document') }}@endif.</p>

    <h2>2. Sua conta</h2>
    <ul>
        <li>Você deve ter pelo menos 18 anos e informar dados verdadeiros e atualizados.</li>
        <li>A conta é pessoal. Cuide da sua senha e dos tokens de API, e nos avise se suspeitar de acesso indevido.</li>
        <li>Você responde pelo que for feito na sua conta, inclusive por supervisores e integrações que autorizar.</li>
    </ul>

    <h2>3. Planos e pagamento</h2>
    <ul>
        <li>O plano Gratuito tem limites de projetos, empresas, histórico e recursos.</li>
        <li>Contas novas recebem {{ config('plans.trial_days') }} dias de teste do plano Premium, sem cobrança ao final.</li>
        <li>O Premium é pago antecipadamente por Pix, pelo período escolhido. O preço é o exibido no momento da compra.</li>
        <li><strong>Não há renovação automática.</strong> Ao fim do período, a conta volta ao plano Gratuito e seus dados são mantidos, mas alguns recursos e períodos do histórico ficam indisponíveis.</li>
        <li>A assinatura é contratada somente no site.</li>
    </ul>

    <h2>4. Arrependimento e reembolso</h2>
    <p>Você pode desistir da compra em até 7 dias após o pagamento e receber o valor de volta, conforme o artigo 49 do Código de Defesa do Consumidor. Depois desse prazo, o acesso continua até o fim do período pago, sem reembolso proporcional, salvo quando a lei determinar o contrário ou houver falha nossa.</p>

    <h2>5. Uso permitido</h2>
    <p>Você concorda em não:</p>
    <ul>
        <li>usar o serviço para fins ilegais ou registrar dados de terceiros sem autorização;</li>
        <li>tentar acessar contas ou dados de outras pessoas;</li>
        <li>contornar limites do plano, sobrecarregar o sistema ou explorar falhas;</li>
        <li>revender ou copiar o serviço sem autorização.</li>
    </ul>

    <h2>6. Seus dados e conteúdo</h2>
    <p>O que você registra continua sendo seu. Você nos autoriza a armazenar e processar esse conteúdo apenas para prestar o serviço. A marca, o código e o visual do Horas PJ pertencem a nós.</p>

    <h2>7. Cálculos e informações fiscais</h2>
    <p>Relatórios, projeções, limites de faturamento e impressões de notas fiscais são ferramentas de apoio, calculadas com os dados que você informa. Confira os valores antes de usá-los em cobranças ou declarações. O Horas PJ não emite notas fiscais e não substitui um contador.</p>

    <h2>8. Disponibilidade</h2>
    <p>Trabalhamos para manter o serviço no ar e fazemos cópias de segurança, mas pode haver interrupções por manutenção, falhas ou problemas de fornecedores. Versões antigas do aplicativo podem deixar de funcionar e exigir atualização.</p>

    <h2>9. Responsabilidade</h2>
    <p>Respondemos pelos danos que causarmos, na forma da lei. Não respondemos por prejuízos causados por dados incorretos informados por você, uso em desacordo com estes termos ou acesso indevido decorrente de descuido com a sua senha. Nada aqui reduz direitos garantidos pelo Código de Defesa do Consumidor.</p>

    <h2>10. Encerramento</h2>
    <p>Você pode <a href="{{ route('legal.delete-account') }}">excluir sua conta</a> quando quiser, no site ou no aplicativo. Podemos suspender contas que violem estes termos, avisando antes sempre que possível. Se o serviço for encerrado, avisaremos com antecedência para que você exporte seus dados, e devolveremos o valor do período pago e não usado.</p>

    <h2>11. Mudanças nos termos</h2>
    <p>Podemos atualizar estes termos. Mudanças importantes serão avisadas no sistema ou por e-mail antes de valerem. Se não concordar, você pode encerrar a conta.</p>

    <h2>12. Contato e lei aplicável</h2>
    <p>@include('legal.contact') Estes termos seguem as leis brasileiras. @if(config('legal.forum'))Fica eleito o foro de {{ config('legal.forum') }}, sem prejuízo do direito do consumidor de acionar a Justiça no seu próprio domicílio.@else O consumidor pode acionar a Justiça no seu próprio domicílio.@endif</p>
@endsection
