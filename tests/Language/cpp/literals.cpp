// Literals and lexical edge cases.
auto integer = 1'000'000;
auto hex = 0xDEAD'BEEFu;
auto binary = 0b1010'1010;
auto octal = 0'755;
auto unsigned_long = 42UL;
auto long_long = 42ll;
auto size = 10uz;
auto floating = 1'234.5e-3;
auto hex_float = 0x1.8p+3f;
auto user_defined = 12_km + 1.5_kg;
auto duration = 10ms + 2s + 1h;

auto plain = "plain \"escaped\" \\ \n \t \x7f é \U0001F600";
auto wide = L"wide";
auto utf8 = u8"utf-8";
auto utf16 = u"utf-16";
auto utf32 = U"utf-32";
auto with_suffix = "text"s;
auto view = "view"sv;

auto raw = R"(raw with "quotes" and \n no escapes)";
auto delimited = R"sql(SELECT ")" FROM t;)sql";
auto multiline = R"json(
{
    "key": "value"
}
)json";
auto wide_raw = LR"(wide raw)";
auto utf8_raw = u8R"x(utf-8 raw)x";

auto chars = {'a', '\'', '\\', '\n', '\0', '\x41', L'w', u'u', U'U', u8'8'};
auto multichar = 'abcd';

int value = a<b ? c : d > e;
bool compare = (x < y) && (y > z);
auto shifted = 1 << 4 >> 2;
auto spaceship = left <=> right;
auto member = object.*pointer + (object_ptr->*method)();
auto scoped = ::global_function();
