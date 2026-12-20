@extends('layouts.legal')

@section('title', 'Política de privacidade')
@section('description', 'Quais dados o Horas PJ coleta, por que usa, com quem compartilha e como você pode acessá-los, corrigi-los ou excluí-los.')

@section('content')
    <p>Esta política explica como o Horas PJ, no site e no aplicativo, trata seus dados pessoais, conforme a Lei Geral de Proteção de Dados (LGPD, Lei nº 13.709/2018).</p>

    <h2>1. Quem é o responsável</h2>
    <p>O controlador dos dados é {{ config('legal.name') ?: 'o Horas PJ' }}@if(config('legal.document')), CPF/CNPJ {{ config('legal.document') }}@endif. @include('legal.contact')</p>

    <h2>2. Quais dados coletamos</h2>
    <ul>
        <li><strong>Cadastro:</strong> nome, e-mail, telefone, CPF ou CNPJ e senha. A senha é guardada de forma cifrada e não pode ser lida por nós.</li>
        <li><strong>Dados que você registra:</strong> lançamentos de horas, cronômetro, projetos, valores, sobreaviso, avisos e anotações.</li>
        <li><strong>Dados de clientes e faturamento:</strong> empresas e seus contatos, faturas, notas fiscais, documentos enviados e dados bancários ou chaves Pix que você cadastrar.</li>
        <li><strong>Assinatura:</strong> plano, valores e situação dos pagamentos. O pagamento é feito por Pix; não coletamos dados de cartão.</li>
        <li><strong>Suporte:</strong> mensagens enviadas nos chamados.</li>
        <li><strong>Dados técnicos:</strong> endereço IP, navegador, sessões, registros de erros e histórico de alterações da conta. No aplicativo, também a versão instalada, a plataforma e o nome do aparelho.</li>
    </ul>
    <p>Se você cadastrar dados de outras pessoas, como o contato de um cliente, deve ter autorização ou outro motivo legal para isso. Nós usamos esses dados apenas para prestar o serviço a você.</p>

    <h2>3. Para que usamos</h2>
    <div class="table" role="region" aria-label="Finalidades e bases legais" tabindex="0">
        <table>
            <thead><tr><th scope="col">Finalidade</th><th scope="col">Base legal (LGPD)</th></tr></thead>
            <tbody>
                <tr><td>Criar sua conta e oferecer os recursos do serviço</td><td>Execução de contrato</td></tr>
                <tr><td>Cobrar a assinatura e confirmar pagamentos</td><td>Execução de contrato e obrigação legal</td></tr>
                <tr><td>Enviar confirmações, códigos de acesso e avisos da conta</td><td>Execução de contrato</td></tr>
                <tr><td>Proteger a conta, evitar fraudes e corrigir falhas</td><td>Legítimo interesse</td></tr>
                <tr><td>Cumprir a lei e atender autoridades</td><td>Obrigação legal</td></tr>
            </tbody>
        </table>
    </div>
    <p>Não vendemos seus dados e não os usamos para publicidade.</p>

    <h2>4. Com quem compartilhamos</h2>
    <ul>
        <li><strong>AbacatePay:</strong> nome, e-mail, telefone e CPF ou CNPJ, para gerar a cobrança Pix.</li>
        <li><strong>BrasilAPI e ViaCEP:</strong> somente o CNPJ ou o CEP que você pedir para consultar.</li>
        <li><strong>Google reCAPTCHA:</strong> dados técnicos do navegador, para impedir acessos automatizados no site.</li>
        <li><strong>Bunny Fonts e jsDelivr:</strong> entregam fontes e componentes das páginas e recebem dados técnicos, como o endereço IP.</li>
        <li><strong>Provedores de hospedagem e de e-mail:</strong> para manter o serviço no ar, enviar mensagens e guardar cópias de segurança.</li>
        <li><strong>Supervisores que você convidar:</strong> veem seu nome, e-mail e horas. Valores, gráficos e exportações dependem das permissões que você conceder, e você pode remover o acesso quando quiser.</li>
        <li><strong>Autoridades:</strong> quando a lei ou uma ordem judicial exigir.</li>
    </ul>
    <p>Alguns desses fornecedores podem tratar dados fora do Brasil. Nesse caso, a transferência segue as regras da LGPD.</p>

    <h2>5. Cookies e armazenamento no aparelho</h2>
    <p>Usamos cookies necessários para manter você conectado e proteger os formulários. O navegador também guarda preferências, como o tema. O Google reCAPTCHA pode usar cookies próprios. Não usamos cookies de publicidade.</p>
    <p>O aplicativo guarda no aparelho o acesso à conta e uma cópia dos dados, para funcionar sem internet. Se você ativar o desbloqueio por biometria, a verificação é feita pelo próprio aparelho: não recebemos sua digital nem seu rosto.</p>

    <h2 id="exclusao">6. Por quanto tempo guardamos</h2>
    <p>Mantemos os dados enquanto a conta existir. Você pode excluí-la no site ou no aplicativo, confirmando a senha: veja <a href="{{ route('legal.delete-account') }}">como excluir sua conta</a>. A exclusão é definitiva e remove o cadastro, os registros e os arquivos enviados.</p>
    <p>As cópias de segurança não são alteradas no mesmo instante e são removidas depois. Podemos manter registros de pagamento e de segurança pelo prazo exigido por lei ou necessário para a defesa de direitos.</p>

    <h2>7. Seus direitos</h2>
    <p>Pela LGPD, você pode pedir:</p>
    <ul>
        <li>a confirmação de que tratamos seus dados e o acesso a eles;</li>
        <li>a correção de dados incompletos ou desatualizados;</li>
        <li>a exclusão, o bloqueio ou a anonimização de dados desnecessários;</li>
        <li>a portabilidade dos dados;</li>
        <li>informações sobre com quem os compartilhamos;</li>
        <li>a oposição a um tratamento que considere irregular.</li>
    </ul>
    <p>Podemos pedir uma confirmação de identidade antes de atender. Se não ficar satisfeito com a resposta, você também pode procurar a Autoridade Nacional de Proteção de Dados (ANPD).</p>

    <h2>8. Como protegemos</h2>
    <p>Usamos conexão cifrada, senhas protegidas, verificação em duas etapas opcional e controle de acesso por conta. Nenhum sistema é totalmente imune a falhas. Se houver um incidente com risco relevante para você, avisaremos você e a ANPD.</p>

    <h2>9. Menores de idade</h2>
    <p>O Horas PJ é destinado a profissionais e não deve ser usado por menores de 18 anos.</p>

    <h2>10. Mudanças nesta política</h2>
    <p>Podemos atualizar este texto. A data no início da página mostra a versão em vigor, e mudanças importantes serão avisadas no sistema ou por e-mail.</p>
@endsection
