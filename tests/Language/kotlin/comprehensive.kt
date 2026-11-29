// Line comment
/* Block comment */
/** KDoc comment */
/**/

@file:JvmName("Comprehensive")

package com.example.app

import kotlin.math.max
import kotlinx.coroutines.flow.Flow
import java.util.*
import com.example.Bar as Baz

// Boolean and null literals
val isTrue = true
val isFalse = false
val nothing: String? = null

// Numbers: decimal, underscores, hex, binary, floats, suffixes
val dec = 42
val million = 1_000_000
val hex = 0xFF_EC_DE_5E
val bin = 0b1010_0101
val long = 100L
val unsigned = 42u
val unsignedLong = 42uL
val unsignedHex = 0xFFu
val dbl = 3.14
val flt = 2.5f
val fltUpper = 2.5F
val exp = 1.5e10
val expNeg = 1e-3
val fraction = .5

// Strings, characters, and templates
val str = "Double quoted"
val escaped = "Quote: \" Tab: \t Dollar: \$name"
val simple = "Hello, $name!"
val expr = "Sum: ${a + b}"
val member = "User: ${user.name.uppercase()}"
val self = "Self: $this"
val ch = 'A'
val newline = '\n'
val quote = '\''
val unicode = '\u0041'

// Raw strings
val raw = """
    |Path: C:\Users\$user
    |Total: ${items.size}
""".trimMargin()

// Operators
a + b - c * d / e % f
x = 1
x += 1; x -= 1; x *= 2; x /= 2; x %= 3
i++; j--
a == b; a != b; a === b; a !== b
a < b; a > b; a <= b; a >= b
p && q || !r
val len = text?.length ?: 0
val forced = text!!.length
val range = 1..10
val until = 0..<10
val ref = ::println

// Annotations
@Target(AnnotationTarget.CLASS, AnnotationTarget.FUNCTION)
@Retention(AnnotationRetention.RUNTIME)
annotation class Fancy(val level: Int = 1)

@Fancy(level = 2)
@Suppress("UNCHECKED_CAST")
@kotlin.jvm.JvmInline
value class UserId(val raw: String)

/**
 * A user of the system.
 *
 * @property name the display name
 */
@Serializable
data class User(
    val name: String,
    var age: Int = 0,
    private val tags: List<String> = emptyList(),
) : Comparable<User>, java.io.Serializable {

    val isAdult: Boolean
        get() = age >= 18

    var nickname: String? = null
        private set

    lateinit var session: Session

    override fun compareTo(other: User): Int = age.compareTo(other.age)

    fun greet(greeting: String = "Hello"): String {
        return "$greeting, $name"
    }

    companion object {
        const val MAX_AGE = 150
        private val cache = mutableMapOf<String, User>()

        @JvmStatic
        fun create(name: String) = User(name = name, age = 0)
    }
}

interface Repository<T : Any> {
    fun find(id: Long): T?
    suspend fun findAll(): List<T>
}

abstract class Base {
    protected abstract val id: Int
    open fun describe(): String = "Base #$id"
}

sealed class Result<out T> {
    data class Success<T>(val value: T) : Result<T>()
    data class Failure(val error: Throwable) : Result<Nothing>()
    data object Loading : Result<Nothing>()
}

enum class Direction {
    NORTH, SOUTH, EAST, WEST
}

enum class Color(val rgb: Int) {
    RED(0xFF0000),
    GREEN(0x00FF00),
    BLUE(0x0000FF);

    fun hex(): String = "#${rgb.toString(16)}"
}

object Registry {
    private val items = mutableListOf<String>()
    fun register(item: String) = items.add(item)
}

typealias Predicate<T> = (T) -> Boolean

fun <T : Comparable<T>> maxOfList(list: List<T>): T? = list.maxOrNull()

fun String.shout(): String = uppercase() + "!"

val String.firstChar: Char get() = this[0]

fun process(users: List<User>) {
    val adults = users.filter { it.isAdult }
    val names = users.map { user -> user.name }
    users.forEachIndexed { index, user -> println("$index: ${user.name}") }
    val (first, second) = Pair(1, 2)

    for (user in users) {
        if (user.age > 65) continue
        println(user)
    }

    when (val result = fetch()) {
        is Result.Success -> println(result.value)
        is Result.Failure -> throw result.error
        else -> {}
    }

    val label = when {
        adults.isEmpty() -> "none"
        adults.size == 1 -> "one"
        else -> "many"
    }

    try {
        risky()
    } catch (e: IllegalStateException) {
        e.printStackTrace()
    } finally {
        cleanup()
    }

    val x = input as? String ?: return
    if (x !is CharSequence && x !in blocked) error("unexpected")
    val count = 0 until 10 step 2
    val pair = "key" to 42
}
