<Html>
    <Body>
        <Container>
            <Text>Order {{ $number }} is on its way, {{ $customer }}.</Text>
            <Img :src="$message->embedData('logo', 'logo.png', 'image/png')" alt="Shop" width="80" height="20" />
        </Container>
    </Body>
</Html>
