// Edge cases for Kotlin coverage

// Nested block comments and KDoc
/* Outer /* Inner /* Deep */ Inner */ Outer */
/** KDoc /** nested */ still KDoc */

// Nested string templates
val nested = "a ${"b ${"c $d"}"} e"
val lambdaInTemplate = "doubled: ${items.map { it * 2 }.joinToString()}"
val braces = "${mapOf("k" to "v")["k"]}"
val dollar = "Price: ${'$'}9.99, lone $ sign, escaped \$name"
val trailingDollar = "end$"
val emptyTemplate = "${}"
val templateCall = "${format(value, width = 4)}"
val implicit = items.map { "<$it>" }

// Raw string edge cases
val quotes = """She said "hi" and left"""
val extraQuotes = """ends with quote""""
val rawTemplate = """
    Name: $name
    Upper: ${name.uppercase()}
    Backslash: \n stays raw
""".trimIndent()

// Character literals
val tab = '\t'
val backslash = '\\'
val dollarChar = '$'
val emoji = "café ☕"

// Numbers next to ranges and members
val r1 = 1..10
val r2 = 1.0..2.0
val d = 16.dp
val sci = 6.022e23
val sciUpper = 1E+5
val bigHex = 0XDEAD_BEEF
val bigBin = 0B1111
val uLong = 0xFFUL

// Backtick identifiers
fun `should parse names with spaces`() {}
val `class` = "reserved word as name"
val `Upper Case` = 1

// Soft and modifier keywords used as names
val value = 1
val data = listOf(1, 2)
val open = data.size
val field = value + open
fun get(index: Int) = data[index]
fun set(key: String, value: Int) {}
val result = get(0)
set("key", 2)
data.forEach { value -> println(value) }
val by = 3
val inner = by
val out = System.out
val where = 4
val catch = where + 1
val import = catch

// Modifiers in many positions
public abstract class Shape protected constructor(val sides: Int)
internal open class Square : Shape(4)
private data object Singleton
sealed interface Event
enum class Level { LOW, HIGH }
inline fun <reified T : Any> typeName(): String = T::class.simpleName ?: "?"
inline fun measure(crossinline block: () -> Unit, noinline after: () -> Unit) {}
infix fun Int.times(other: Int): Int = this * other
operator fun Point.plus(other: Point) = Point(x + other.x, y + other.y)
tailrec fun gcd(a: Int, b: Int): Int = if (b == 0) a else gcd(b, a % b)
external fun nativeCall(): Int
expect fun platformName(): String
actual fun platformName(): String = "JVM"
fun interface Callback {
    fun invoke(value: Int)
}
fun sum(vararg numbers: Int): Int = numbers.sum()
val handler: suspend () -> Unit = {}

// Accessors
class Counter {
    var count: Int = 0
        private set
    val isZero get() = count == 0
    var name: String = ""
        get() = field.trim()
        set(value) {
            field = value.lowercase()
        }
    @get:JvmName("total") val total: Int get() = count
    init {
        require(count >= 0) { "negative" }
    }
    constructor(start: Int) : this() {
        count = start
    }
}

// Delegation and generics
class Logged<T>(private val delegate: MutableList<T>) : MutableList<T> by delegate
class Cache<K, V> where K : Comparable<K>, V : Any {
    private val store by lazy { HashMap<K, V>() }
    val size: Int by Delegates.notNull()
}
fun <T> copy(from: Array<out T>, to: Array<in T>) {}
val empty = emptyList<String>()
val typed = mapOf<String, List<Int>>()
val compare = a < b && c > d
val star: List<*> = listOf<Any>()

// Lambdas, labels, and references
val sumOf = { a: Int, b: Int -> a + b }
val pairs = mapOf(1 to "a").map { (key, value) -> "$key=$value" }
val typedDestructuring = entries.map { (k, v): Map.Entry<String, Int> -> k.length + v }
val ignore = list.forEach { _ -> }
outer@ for (i in 1..3) {
    inner@ for (j in 1..3) {
        if (j == 2) continue@outer
        if (i == 3) break@inner
    }
}
list.forEach lit@{
    if (it == 0) return@lit
}
val length = String::length
val kclass = User::class
val javaClass = User::class.java
val ctor = ::User
class Outer {
    inner class Inner {
        fun self() = this@Outer
    }
}
class Child : Parent() {
    override fun greet() = super<Parent>.greet()
}

// Object expressions and enum bodies
val listener = object : Runnable, AutoCloseable {
    override fun run() {}
    override fun close() {}
}
enum class Op(val symbol: String) {
    @Deprecated("use MINUS")
    PLUS("+") {
        override fun apply(a: Int, b: Int) = a + b
    },
    MINUS("-") {
        override fun apply(a: Int, b: Int) = a - b
    };

    abstract fun apply(a: Int, b: Int): Int
}

// Casts, null safety, and type checks
val safe = obj as? String
val unsafe = obj as String
val elvis = maybe ?: throw IllegalArgumentException("missing")
val chain = user?.address?.city ?: "unknown"
val notNull = maybe!!
if (obj is String) println(obj.length)
if (obj !is Int) return
if (3 !in 1..2) return
val identity = a === b || a !== c

// Infix calls
val shifted = 1 shl 2
val pair = "key" to "value"
val zipped = listA zip listB
val steps = 10 downTo 0 step 2
val combined = (a and b) or c

// Annotations with arguments and targets
@Suppress("UNUSED_PARAMETER", "DEPRECATION")
@field:Volatile
@set:Inject
@param:Named("id")
@Target(AnnotationTarget.FUNCTION) annotation class Marker
@Deprecated(message = "old", replaceWith = ReplaceWith("new()"), level = DeprecationLevel.ERROR)
fun old() {}
val email = "user@example.com"
@[Inject Named("primary")] lateinit var dependency: Service

// Unterminated constructs at end of line
val brokenString = "never closed
val brokenChar = 'x
